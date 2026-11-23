<?php

uses(Tests\TestCase::class);

test('record tables retain one accessible data source with real mobile field labels', function (string $path) {
    $source = file_get_contents(base_path('resources/views/'.$path.'.blade.php'));
    preg_match_all('/<table\b.*?<\/table>/s', $source, $tables);

    expect($tables[0])->not->toBeEmpty();
    foreach ($tables[0] as $table) {
        expect($table)->toContain('data-mobile-records')->toContain('role="table"');
        preg_match_all('/<td\b([^>]*)>(.*?)<\/td>/s', $table, $cells, PREG_SET_ORDER);
        foreach ($cells as $cell) {
            if (! str_contains($cell[1], 'colspan')) {
                expect($cell[2])->toContain('class="mobile-field-label"');
            }
        }
    }
})->with([
    'admin/billing', 'admin/payments', 'admin/providers', 'admin/users', 'admin/reports',
    'provider/consumers', 'provider/readings', 'provider/reading-history', 'provider/billing',
    'provider/payments', 'provider/service', 'provider/summary', 'provider/consumption-report',
    'provider/billing-report', 'consumer/connection', 'components/dashboard-chart',
]);

test('mobile cards preserve desktop and print tables and avoid page wide forced word splitting', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('@media screen and (max-width: 767px)')
        ->toContain('[data-mobile-records]')
        ->not->toContain(':is(.provider-page, .client-page) { overflow-wrap: anywhere; }');
});

test('monthly chart cards label each dynamic series with its unit while retaining every value', function () {
    $view = $this->blade('<x-dashboard-chart variant="grouped-bars" title="Billing" description="Monthly activity" :data="$data" :series="$series" />', [
        'data' => [['month' => 'Oct 2026', 'billed' => '123.45', 'collected' => '0.00']],
        'series' => ['billed' => 'Billed', 'collected' => 'Collected'],
    ]);
    $document = new DOMDocument;
    @$document->loadHTML((string) $view);
    $elements = new DOMXPath($document);

    expect($elements->query('//table[@data-mobile-records]'))->toHaveCount(1);
    expect($elements->query('//table/tbody/tr'))->toHaveCount(1);
    expect($elements->query('//td/span[@class="mobile-field-label"]')->item(0)?->textContent)->toBe('Billed (PHP)');
    expect($elements->query('//td/span[@class="mobile-field-label"]')->item(1)?->textContent)->toBe('Collected (PHP)');
    $view->assertSee('123.45')->assertSee('0.00');
});
