<?php

use App\Actions\PaymentService;
use App\Models\Bill;
use App\Models\Connection;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->connection = Connection::factory()->create();
    $this->client = User::factory()->create(['consumer_id' => $this->connection->consumer_id]);
    $this->staff = User::factory()->waterProvider()->create(['water_provider_id' => $this->connection->water_provider_id]);
    $this->bill = fn (array $attributes = []) => Bill::factory()->create($attributes + ['connection_id' => Connection::factory()->create([
        'consumer_id' => $this->connection->consumer_id, 'water_provider_id' => $this->connection->water_provider_id,
    ])->id]);
});

function consumerBillsElements($response): DOMXPath
{
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="utf-8" ?>'.$response->getContent());

    return new DOMXPath($document);
}

function consumerBillStatus($response, Bill $bill): string
{
    return consumerBillsElements($response)->evaluate('normalize-space(//table/tbody/tr[.//td[normalize-space(.)="'.$bill->number.'"]]//*[@data-flux-badge])');
}

test('my bills displays a scrollable table with receipt and payment actions and account totals', function () {
    $bill = ($this->bill)();
    Payment::factory()->create(['bill_id' => $bill->id]);
    $response = $this->actingAs($this->client)->get(route('portal.section', 'bills'))->assertOk();
    $elements = consumerBillsElements($response);

    expect($elements->query('//div[contains(@class, "overflow-x-auto")]/table'))->toHaveCount(1);
    expect($elements->query('//table/thead/tr/th[@scope="col"]'))->toHaveCount(8);
    expect($elements->query('//table[@data-mobile-records]'))->toHaveCount(0);
    foreach (['Bill number', 'Billing period', 'Consumption', 'Total', 'Due date', 'Remaining balance', 'Status', 'Actions'] as $column) {
        expect($elements->query('//table/thead/tr/th[normalize-space(.)="'.$column.'"]'))->toHaveCount(1);
    }
    foreach ([$bill->number, $bill->period_month->format('M Y'), '10.000 m³', '₱150.00', $bill->due_at->format('M d, Y')] as $value) {
        expect($elements->query('//table/tbody/tr/td[normalize-space(.)="'.$value.'"]')->length)->toBeGreaterThan(0);
    }
    expect(consumerBillStatus($response, $bill))->toBe('Pending');
    expect($elements->query('//table//a[@data-document-preview][@href="'.route('bills.print', $bill).'"]'))->toHaveCount(1);
    expect($elements->query('//table//a[@href="'.route('portal.section', ['section' => 'payments', 'bill' => $bill->id]).'"]'))->toHaveCount(1);
    foreach (['Outstanding balance' => '₱150.00', 'Pending bills' => '1', 'Unpaid bills' => '0', 'Paid bills' => '0'] as $label => $value) {
        expect($elements->evaluate('normalize-space(//*[@data-flux-card][.//*[normalize-space(.)="'.$label.'"]]//*[@data-flux-heading])'))->toBe($value);
    }
    expect($bill->fresh()->balance())->toBe('150.00');
    expect($bill->fresh()->paymentStatus())->toBe('Unpaid');
});

test('a newly submitted partial payment shows pending without reducing the balance', function () {
    Storage::fake('local');
    $bill = ($this->bill)(['due_at' => today()->subDay()]);
    $this->actingAs($this->client)->post(route('portal.payments.store'), [
        'bill_id' => $bill->id, 'reference' => 'PARTIAL-BILL', 'amount' => '0.01', 'paid_at' => today()->toDateString(),
        'proof' => UploadedFile::fake()->create('receipt.pdf', 5, 'application/pdf'),
    ])->assertSessionHasNoErrors();
    expect(Payment::sole()->items->sole()->amount)->toBe('0.01');

    $response = $this->get(route('portal.section', 'bills'))->assertOk()->assertSee('₱150.00');
    expect(consumerBillStatus($response, $bill))->toBe('Pending');
    expect($bill->fresh()->balance())->toBe('150.00');
    expect($bill->fresh()->paymentStatus())->toBe('Overdue');
});

test('combined pending submissions mark only positive funded items and never fall back to an anchor with items', function () {
    $anchor = ($this->bill)();
    $funded = ($this->bill)();
    $partial = ($this->bill)();
    $zero = ($this->bill)();
    $negative = ($this->bill)();
    $payment = Payment::factory()->create(['bill_id' => $anchor->id]);
    $payment->items()->createMany([
        ['bill_id' => $funded->id, 'amount' => '49.99'], ['bill_id' => $partial->id, 'amount' => '0.01'],
        ['bill_id' => $zero->id, 'amount' => '0.00'], ['bill_id' => $negative->id, 'amount' => '-1.00'],
    ]);
    $onlyZero = Payment::factory()->create(['bill_id' => $anchor->id]);
    $onlyZero->items()->create(['bill_id' => $anchor->id, 'amount' => '0.00']);

    $response = $this->actingAs($this->client)->get(route('portal.section', 'bills'))->assertOk();
    foreach ([$funded, $partial] as $bill) {
        expect(consumerBillStatus($response, $bill))->toBe('Pending');
    }
    foreach ([$anchor, $zero, $negative] as $bill) {
        expect(consumerBillStatus($response, $bill))->toBe('Unpaid');
    }
    $response->assertViewHas('billSummary', fn ($summary) => $summary && (int) $summary->pending_count === 2 && (int) $summary->unpaid_count === 3);
});

test('rejection returns a bill to its accounting status and leaves other pending submissions active', function () {
    $bill = ($this->bill)(['due_at' => today()->subDay()]);
    $first = Payment::factory()->create(['bill_id' => $bill->id]);
    $second = Payment::factory()->create(['bill_id' => $bill->id]);
    $this->actingAs($this->client)->get(route('portal.section', 'bills'))->assertOk()
        ->assertViewHas('billSummary', fn ($summary) => $summary && (int) $summary->pending_count === 1);

    $this->actingAs($this->staff)->post(route('provider.payments.reject', $first), ['remarks' => 'Unreadable proof'])->assertSessionHasNoErrors();
    $response = $this->actingAs($this->client)->get(route('portal.section', 'bills'))->assertOk();
    expect(consumerBillStatus($response, $bill))->toBe('Pending');
    $this->actingAs($this->staff)->post(route('provider.payments.reject', $second), ['remarks' => 'Duplicate submission'])->assertSessionHasNoErrors();

    $response = $this->actingAs($this->client)->get(route('portal.section', 'bills'))->assertOk();
    expect(consumerBillStatus($response, $bill))->toBe('Overdue');
    expect($bill->fresh()->balance())->toBe('150.00');
    $response->assertViewHas('billSummary', fn ($summary) => $summary && (int) $summary->pending_count === 0 && (int) $summary->unpaid_count === 1);
});

test('verification restores partial or paid accounting status and updates account totals', function (string $amount, string $status, string $balance, int $unpaid, int $paid) {
    $bill = ($this->bill)();
    $payment = Payment::factory()->create(['bill_id' => $bill->id, 'amount' => $amount]);
    $payment->items()->create(['bill_id' => $bill->id, 'amount' => $amount]);
    $response = $this->actingAs($this->client)->get(route('portal.section', 'bills'))->assertOk();
    expect(consumerBillStatus($response, $bill))->toBe('Pending');

    app(PaymentService::class)->verify($payment, $this->staff);
    $response = $this->get(route('portal.section', 'bills'))->assertOk();
    expect(consumerBillStatus($response, $bill))->toBe($status);
    $response->assertViewHas('billSummary', fn ($summary) => $summary && bccomp((string) $summary->outstanding, $balance, 2) === 0 && (int) $summary->pending_count === 0 && (int) $summary->unpaid_count === $unpaid && (int) $summary->paid_count === $paid);
})->with([
    'partial' => ['40.00', 'Partially Paid', '110.00', 1, 0],
    'paid' => ['150.00', 'Paid', '0.00', 0, 1],
]);

test('verifying one partial submission preserves pending while another submission remains', function () {
    $bill = ($this->bill)();
    $first = Payment::factory()->create(['bill_id' => $bill->id, 'amount' => '40.00']);
    Payment::factory()->create(['bill_id' => $bill->id, 'amount' => '20.00']);
    app(PaymentService::class)->verify($first, $this->staff);

    $response = $this->actingAs($this->client)->get(route('portal.section', 'bills'))->assertOk();
    expect(consumerBillStatus($response, $bill))->toBe('Pending');
    expect($bill->fresh()->balance())->toBe('110.00');
    $response->assertViewHas('billSummary', fn ($summary) => $summary && bccomp((string) $summary->outstanding, '110.00', 2) === 0 && (int) $summary->pending_count === 1 && (int) $summary->unpaid_count === 0);
});

test('account summaries classify fully allocated fractional amounts as paid', function () {
    $bill = ($this->bill)(['total' => '0.80']);
    foreach (['0.10', '0.70'] as $amount) {
        app(PaymentService::class)->verify(Payment::factory()->create(['bill_id' => $bill->id, 'amount' => $amount]), $this->staff);
    }

    $response = $this->actingAs($this->client)->get(route('portal.section', 'bills'))->assertOk();
    expect(consumerBillStatus($response, $bill))->toBe('Paid');
    $response->assertViewHas('billSummary', fn ($summary) => $summary && (float) $summary->outstanding === 0.0 && (int) $summary->unpaid_count === 0 && (int) $summary->paid_count === 1);
});

test('void and paid rows take precedence over pending and are not offered payment actions', function () {
    $void = ($this->bill)(['status' => 'void']);
    $paid = ($this->bill)();
    $verified = Payment::factory()->create(['bill_id' => $paid->id, 'amount' => '150.00']);
    app(PaymentService::class)->verify($verified, $this->staff);
    foreach ([$void, $paid] as $bill) {
        Payment::factory()->create(['bill_id' => $bill->id]);
    }
    $response = $this->actingAs($this->client)->get(route('portal.section', 'bills'))->assertOk();
    expect(consumerBillStatus($response, $void))->toBe('Void');
    expect(consumerBillStatus($response, $paid))->toBe('Paid');
    expect(consumerBillsElements($response)->query('//table//a[contains(@href, "section=payments")]'))->toHaveCount(0);
    foreach ([$void, $paid] as $bill) {
        $response->assertDontSee(route('portal.section', ['section' => 'payments', 'bill' => $bill->id]), false);
    }
    $response->assertViewHas('billSummary', fn ($summary) => $summary && bccomp((string) $summary->outstanding, '0.00', 2) === 0 && (int) $summary->pending_count === 0 && (int) $summary->unpaid_count === 0 && (int) $summary->paid_count === 1);
});

test('bills and pending submissions are scoped to both the consumer and provider', function () {
    $own = ($this->bill)();
    $otherConsumer = Bill::factory()->create(['water_provider_id' => $own->water_provider_id]);
    $otherProvider = Bill::factory()->createQuietly(['consumer_id' => $own->consumer_id]);
    $foreignConsumerPayment = Payment::factory()->create(['bill_id' => $otherConsumer->id]);
    $foreignConsumerPayment->items()->create(['bill_id' => $own->id, 'amount' => '1.00']);
    $foreignConsumerPayment->update(['bill_id' => $own->id]);
    Payment::factory()->create(['bill_id' => $own->id, 'consumer_id' => $otherConsumer->consumer_id]);
    $foreignProviderPayment = Payment::factory()->create(['bill_id' => $otherProvider->id]);
    $foreignProviderPayment->items()->create(['bill_id' => $own->id, 'amount' => '1.00']);
    $foreignProviderPayment->update(['bill_id' => $own->id]);
    Payment::factory()->create(['bill_id' => $own->id, 'water_provider_id' => $otherProvider->water_provider_id]);
    $ownPayment = Payment::factory()->create(['bill_id' => $own->id]);
    $ownPayment->items()->create(['bill_id' => $otherProvider->id, 'amount' => '1.00']);

    $response = $this->actingAs($this->client)->get(route('portal.section', 'bills'))->assertOk()
        ->assertDontSee($otherConsumer->number)->assertDontSee($otherProvider->number);
    expect(consumerBillStatus($response, $own))->toBe('Unpaid');
    $response->assertViewHas('bills', fn ($bills) => $bills->total() === 1);
    $response->assertViewHas('billSummary', fn ($summary) => $summary && bccomp((string) $summary->outstanding, '150.00', 2) === 0 && (int) $summary->pending_count === 0 && (int) $summary->unpaid_count === 1);
});

test('account summaries include bills beyond the current page with stable newest first pagination', function () {
    $oldPending = ($this->bill)(['period_month' => today()->startOfMonth()->subMonth(), 'total' => '20.01']);
    Payment::factory()->create(['bill_id' => $oldPending->id, 'amount' => '0.01']);
    $paid = ($this->bill)(['total' => '0.00']);
    $void = ($this->bill)(['status' => 'void', 'total' => '999.99']);
    $bills = collect(range(1, 21))->map(fn () => ($this->bill)(['total' => '10.01']));
    $partial = Payment::factory()->create(['bill_id' => $bills->first()->id, 'status' => 'verified']);
    PaymentAllocation::factory()->create(['payment_id' => $partial->id, 'amount' => '0.01']);

    foreach ([1, 2] as $page) {
        $response = $this->actingAs($this->client)->get(route('portal.section', ['section' => 'bills', 'page' => $page]))->assertOk();
        $response->assertViewHas('billSummary', fn ($summary) => $summary && bccomp((string) $summary->outstanding, '230.21', 2) === 0 && (int) $summary->pending_count === 1 && (int) $summary->unpaid_count === 21 && (int) $summary->paid_count === 1);
        $response->assertViewHas('bills', fn ($results) => $results->total() === 24 && $results->perPage() === 20 && $results->first()->id === ($page === 1 ? $bills->last()->id : $bills->first()->id));
    }
});

test('an empty bill account has a table empty state and zero summaries', function () {
    $response = $this->actingAs($this->client)->get(route('portal.section', 'bills'))->assertOk();
    $elements = consumerBillsElements($response);
    expect($elements->query('//table/tbody/tr/td[@colspan="8"][contains(., "Your provider has not generated any bills yet.")]'))->toHaveCount(1);
    $response->assertViewHas('billSummary', fn ($summary) => $summary && bccomp((string) $summary->outstanding, '0.00', 2) === 0 && (int) $summary->pending_count === 0 && (int) $summary->unpaid_count === 0 && (int) $summary->paid_count === 0);
});

test('bill viewing and payment action permissions remain enforced', function () {
    $bill = ($this->bill)();
    RolePermission::factory()->create(['role' => 'consumer', 'permission' => 'payments.view', 'allowed' => false]);
    $response = $this->actingAs($this->client)->get(route('portal.section', 'bills'))->assertOk();
    $response->assertSee(route('bills.print', $bill), false)
        ->assertDontSee(route('portal.section', ['section' => 'payments', 'bill' => $bill->id]), false);

    RolePermission::factory()->create(['role' => 'consumer', 'permission' => 'billing.view', 'allowed' => false]);
    $this->get(route('portal.section', 'bills'))->assertForbidden();
});

test('bill pending status does not issue a payment query per row', function () {
    foreach (range(1, 20) as $index) {
        $bill = ($this->bill)();
        Payment::factory()->create(['bill_id' => $bill->id]);
    }
    DB::enableQueryLog();
    $response = $this->actingAs($this->client)->get(route('portal.section', 'bills'))->assertOk();
    $queries = collect(DB::getQueryLog())->filter(fn ($query) => str_contains(strtolower($query['query']), 'payments'));
    DB::disableQueryLog();

    expect($queries->count())->toBeLessThanOrEqual(4);
    expect(consumerBillsElements($response)->query('//table/tbody/tr//*[@data-flux-badge][normalize-space(.)="Pending"]'))->toHaveCount(20);
});
