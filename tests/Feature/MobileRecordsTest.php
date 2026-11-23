<?php

use App\Models\Bill;
use App\Models\Payment;
use App\Models\SupportTicket;
use App\Models\User;

test('an empty dynamic report renders one message spanning its columns', function () {
    $admin = User::factory()->superAdmin()->create();
    $response = $this->actingAs($admin)->get(route('admin.reports.index', ['type' => 'billing']))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $elements = new DOMXPath($document);

    expect($elements->query('//table[@data-mobile-records]/tbody/tr[@data-card-empty]/td[@colspan="7"]'))->toHaveCount(1);
    $response->assertSee('No records match this report and filter.');
});

test('mobile bill sorting retains the search and selected ordering outside the table header', function () {
    $bill = Bill::factory()->create();
    $bill->consumer->update(['name' => 'Mobile Client']);
    $staff = User::factory()->waterProvider()->create(['water_provider_id' => $bill->water_provider_id]);
    $response = $this->actingAs($staff)->get(route('provider.billing.index', [
        'search' => 'Mobile', 'sort' => 'balance', 'direction' => 'asc',
    ]))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $elements = new DOMXPath($document);
    $form = '//form[@class="mobile-record-sort"]';

    expect($elements->query($form))->toHaveCount(1);
    expect($elements->query($form.'/ancestor::table'))->toHaveCount(0);
    expect($elements->query($form.'//input[@name="search"]')->item(0)->getAttribute('value'))->toBe('Mobile');
    expect($elements->query($form.'//select[@name="sort"]/option[@selected]')->item(0)->getAttribute('value'))->toBe('balance');
    expect($elements->query($form.'//select[@name="direction"]/option[@selected]')->item(0)->getAttribute('value'))->toBe('asc');
    expect($elements->query('//table[@data-mobile-records]/tbody/tr[not(@data-card-section)]'))->toHaveCount(1);
});

test('each dynamic administration report labels its values with the corresponding column', function (string $type) {
    $bill = Bill::factory()->create();
    Payment::factory()->create(['bill_id' => $bill->id, 'status' => 'verified']);
    SupportTicket::factory()->create(['water_provider_id' => $bill->water_provider_id, 'consumer_id' => $bill->consumer_id, 'escalated_at' => now()]);
    $admin = User::factory()->superAdmin()->create();
    $response = $this->actingAs($admin)->get(route('admin.reports.index', ['type' => $type]))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $elements = new DOMXPath($document);
    $labels = $elements->query('//table[@data-mobile-records]/tbody/tr[1]/td/span[@class="mobile-field-label"]');

    expect(array_map(fn ($label) => $label->textContent, iterator_to_array($labels)))->toBe($response->viewData('headers'));
    expect($elements->query('//table[@data-mobile-records]/tbody/tr[1]/td[@data-card-field="identity"]'))->toHaveCount(1);
})->with(['providers', 'consumers', 'billing', 'balances', 'payments', 'collections', 'performance', 'disputes']);

test('a monthly consumer history card retains all eleven fields and the bill preview once', function () {
    $bill = Bill::factory()->create(['period_month' => '2026-10-01', 'number' => 'MOBILE-BILL']);
    $staff = User::factory()->waterProvider()->create(['water_provider_id' => $bill->water_provider_id]);
    Payment::factory()->create(['bill_id' => $bill->id, 'paid_at' => '2026-10-15', 'status' => 'pending']);
    $response = $this->actingAs($staff)->get(route('provider.consumers.index', [
        'preview_consumer' => $bill->consumer_id, 'period' => '2026-10',
    ]))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $elements = new DOMXPath($document);
    $row = '(//table[@data-mobile-records])[2]/tbody/tr[1]';

    expect($elements->query($row.'/td'))->toHaveCount(11);
    expect($elements->query($row.'/td/span[@class="mobile-field-label"]'))->toHaveCount(11);
    expect($elements->query($row.'//a[@data-document-preview]'))->toHaveCount(1);
    expect($elements->query($row.'//a[@data-document-preview]')->item(0)->textContent)->toBe('MOBILE-BILL');
    $response->assertSee('Usage details · Meters')->assertSee('Amount details · Balance')->assertSee('Payment details · Pending')->assertSee('1 pending');
});
