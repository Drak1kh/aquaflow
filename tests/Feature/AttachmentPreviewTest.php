<?php

use App\Models\Payment;
use App\Models\Consumer;
use App\Models\RolePermission;
use App\Models\SupportTicket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Models\WaterProvider;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function attachmentPreviewContext(string $endpoint, string $path): array
{
    if (str_ends_with($endpoint, 'payment')) {
        $record = Payment::factory()->create(['proof_path' => $path]);
        $name = basename($path);
        $route = match ($endpoint) {
            'provider-payment' => 'payments.proof',
            'consumer-payment' => 'portal.payments.proof',
            'admin-payment' => 'admin.payments.proof',
        };
    } else {
        $ticket = SupportTicket::factory()->create(['escalated_at' => now()]);
        $record = TicketMessage::factory()->create(['support_ticket_id' => $ticket->id, 'attachment_path' => $path, 'attachment_name' => 'Original proof.'.pathinfo($path, PATHINFO_EXTENSION)]);
        $name = $record->attachment_name;
        $route = match ($endpoint) {
            'provider-ticket' => 'provider.tickets.attachment',
            'consumer-ticket' => 'portal.tickets.attachment',
            'admin-ticket' => 'admin.tickets.attachment',
        };
    }
    $owner = $record instanceof Payment ? $record : $record->supportTicket;
    $user = match (explode('-', $endpoint)[0]) {
        'provider' => User::factory()->waterProvider()->create(['water_provider_id' => $owner->water_provider_id]),
        'consumer' => User::factory()->create(['consumer_id' => $owner->consumer_id]),
        'admin' => User::factory()->superAdmin()->create(),
    };

    return [$user, route($route, $record), $name, $record];
}

dataset('attachment endpoints', ['provider-payment', 'consumer-payment', 'admin-payment', 'provider-ticket', 'consumer-ticket', 'admin-ticket']);

test('allowed attachment previews are inline with server detected types and original filenames', function (string $endpoint, string $extension, string $mime) {
    Storage::fake('local');
    $file = $extension === 'pdf'
        ? UploadedFile::fake()->createWithContent('proof.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF")
        : UploadedFile::fake()->image('proof.'.$extension);
    $path = $file->store('private-proofs', 'local');
    [$user, $url, $name] = attachmentPreviewContext($endpoint, $path);

    $response = $this->actingAs($user)->get($url.'?preview=1')->assertOk()
        ->assertHeader('Content-Type', $mime)->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Content-Disposition'))->toStartWith('inline;')->toContain($name);
    expect($response->headers->get('Cache-Control'))->toContain('private')->toContain('no-store');
    expect($response->streamedContent())->toBe(Storage::disk('local')->get($path));
    $this->head($url.'?preview=1')->assertOk()->assertHeader('Content-Type', $mime);
})->with('attachment endpoints')->with([
    ['pdf', 'application/pdf'], ['jpg', 'image/jpeg'], ['jpeg', 'image/jpeg'], ['png', 'image/png'],
]);

test('ordinary attachment links retain their disposition and explicit downloads always download', function (string $endpoint) {
    Storage::fake('local');
    $path = UploadedFile::fake()->image('proof.png')->store('private-proofs', 'local');
    [$user, $url, $name] = attachmentPreviewContext($endpoint, $path);

    $ordinary = $this->actingAs($user)->get($url)->assertOk();
    expect($ordinary->headers->get('Content-Disposition'))->toStartWith($endpoint === 'provider-payment' ? 'inline;' : 'attachment;')->toContain($name);
    foreach (['?download=1', '?preview=1&download=1'] as $query) {
        $download = $this->get($url.$query)->assertOk();
        expect($download->headers->get('Content-Disposition'))->toStartWith('attachment;')->toContain($name);
    }
})->with('attachment endpoints');

test('unsupported attachment content is never served inline even with an allowed filename', function (string $endpoint) {
    Storage::fake('local');
    Storage::disk('local')->put('private-proofs/disguised.png', '<html><script>alert(1)</script></html>');
    [$user, $url] = attachmentPreviewContext($endpoint, 'private-proofs/disguised.png');

    $response = $this->actingAs($user)->get($url.'?preview=1')->assertOk();
    expect($response->headers->get('Content-Disposition'))->toStartWith('attachment;');
})->with('attachment endpoints');

test('missing attachment files return not found before streaming', function (string $endpoint) {
    Storage::fake('local');
    [$user, $url] = attachmentPreviewContext($endpoint, 'private-proofs/missing.pdf');
    $this->actingAs($user)->get($url.'?preview=1')->assertNotFound();
})->with('attachment endpoints');

test('consumer proof previews retain ownership and payment permission checks', function () {
    Storage::fake('local');
    $path = UploadedFile::fake()->image('proof.png')->store('private-proofs', 'local');
    [$owner, $url] = attachmentPreviewContext('consumer-payment', $path);
    $other = User::factory()->create(['consumer_id' => Consumer::factory()->create()->id]);

    $this->actingAs($other)->get($url.'?preview=1')->assertNotFound();
    $this->actingAs($owner)->get($url.'?preview=1')->assertOk();
    RolePermission::create(['role' => $owner->role->value, 'permission' => 'payments.view', 'allowed' => false]);
    $this->get($url.'?preview=1')->assertForbidden();
});

test('ticket previews retain foreign scope internal note and permission restrictions', function (string $endpoint) {
    Storage::fake('local');
    $path = UploadedFile::fake()->image('proof.png')->store('private-proofs', 'local');
    [$owner, $url, , $message] = attachmentPreviewContext($endpoint, $path);
    $outsider = $endpoint === 'provider-ticket'
        ? User::factory()->waterProvider()->create(['water_provider_id' => WaterProvider::factory()->create()->id])
        : User::factory()->create(['consumer_id' => Consumer::factory()->create()->id]);

    $this->actingAs($outsider)->get($url.'?preview=1')->assertNotFound();
    $this->actingAs($owner)->get($url.'?preview=1')->assertOk();
    $message->update(['internal' => true]);
    $this->get($url.'?preview=1')->assertNotFound();
    $message->update(['internal' => false]);
    RolePermission::create(['role' => $owner->role->value, 'permission' => 'tickets.view', 'allowed' => false]);
    $this->get($url.'?preview=1')->assertForbidden();
})->with(['consumer-ticket', 'provider-ticket']);

test('admin attachment previews require admin access and escalated tickets while permitting internal notes', function () {
    Storage::fake('local');
    $path = UploadedFile::fake()->image('proof.png')->store('private-proofs', 'local');
    [$admin, $url, , $message] = attachmentPreviewContext('admin-ticket', $path);
    $message->update(['internal' => true]);
    $this->actingAs($admin)->get($url.'?preview=1')->assertOk();
    $message->supportTicket->update(['escalated_at' => null]);
    $this->get($url.'?preview=1')->assertNotFound();
    $this->actingAs(User::factory()->waterProvider()->create(['water_provider_id' => WaterProvider::factory()->create()->id]))->get($url.'?preview=1')->assertForbidden();
    [, $paymentUrl] = attachmentPreviewContext('admin-payment', $path);
    $this->get($paymentUrl.'?preview=1')->assertForbidden();
});
