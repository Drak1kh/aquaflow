<x-layouts::app title="My Connection">
<section class="client-page w-full min-w-0">
@include('partials.settings-heading')
<x-pages::settings.layout heading="My Connection" subheading="Your provider maintains these official connection and meter records. Use Help & Support to request a correction." :wide="true">
<div class="space-y-6">
@forelse ($connections as $connection)
<section class="space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <flux:heading level="2" size="lg">Connection {{ $connection->number }}</flux:heading>
        <flux:badge :color="$connection->status === 'active' ? 'green' : 'zinc'">{{ ucfirst(str_replace('_', ' ', $connection->status)) }}</flux:badge>
    </div>
    <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @foreach (['Meter number' => $connection->meter_number, 'Service address' => $consumer->address, 'Installation date' => $connection->installed_at?->format('M d, Y') ?? 'Not recorded', 'Previous reading' => $connection->latestReading?->previous_reading ?? 'Not recorded', 'Current reading' => $connection->latestReading?->current_reading ?? 'Not recorded', 'Latest billing period' => $connection->latestReading?->period_month->format('M Y') ?? 'Not recorded'] as $label => $value)
        <div class="min-w-0 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900"><dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ $label }}</dt><dd class="mt-1 font-medium">{{ $value }}</dd></div>
    @endforeach
    @if ($connection->latestReading)<div class="min-w-0 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900"><dt class="text-sm text-zinc-500 dark:text-zinc-400">Latest consumption</dt><dd class="mt-1 font-medium">{{ bcsub($connection->latestReading->current_reading, $connection->latestReading->previous_reading, 3) }} m³</dd></div>@endif
    </dl>
</section>
@empty <flux:text>Your provider has not assigned a water connection yet.</flux:text> @endforelse
{{ $connections->links() }}
<section class="space-y-4">
<flux:heading level="2" size="lg">Meter reading history</flux:heading>
<form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end">
    @if(request('connection'))<input type="hidden" name="connection" value="{{ request('connection') }}">@endif
    <flux:input name="month" type="month" label="Billing month" :value="request('month')" />
    <flux:button type="submit">Filter history</flux:button>
</form>
<div class="overflow-x-auto"><table data-mobile-records role="table" class="w-full text-left text-sm"><thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col" class="p-3">Meter</th><th role="columnheader" scope="col" class="p-3">Period</th><th role="columnheader" scope="col" class="p-3">Previous</th><th role="columnheader" scope="col" class="p-3">Current</th><th role="columnheader" scope="col" class="p-3">Consumption m³</th><th role="columnheader" scope="col" class="p-3">Recorded</th></tr></thead><tbody role="rowgroup">
@forelse($readings as $reading)<tr role="row"><td role="cell" data-card-field="identity" class="p-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Meter') }}</span>{{ $reading->connection->meter_number }}</td><td role="cell" data-card-field="short" class="p-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Period') }}</span>{{ $reading->period_month->format('M Y') }}</td><td role="cell" data-card-field="short" class="p-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Previous (m³)') }}</span>{{ $reading->previous_reading }}</td><td role="cell" data-card-field="short" class="p-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Current (m³)') }}</span>{{ $reading->current_reading }}</td><td role="cell" data-card-field="full" class="p-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Consumption m³') }}</span>{{ bcsub($reading->current_reading, $reading->previous_reading, 3) }}</td><td role="cell" data-card-field="short" class="p-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Recorded') }}</span>{{ $reading->created_at->format('M d, Y') }}</td></tr>
@empty <tr data-card-empty role="row"><td role="cell" colspan="6" class="p-4">No readings match this period.</td></tr> @endforelse
</tbody></table></div>{{ $readings->links() }}
</section>
<section class="space-y-3"><flux:heading level="2" size="lg">Service and request history</flux:heading>
@forelse($events as $event)<flux:card>{{ ucfirst(str_replace('_', ' ', $event->action)) }} · {{ $event->connection->meter_number }} · {{ $event->created_at->format('M d, Y') }}<flux:text>{{ $event->reason }}</flux:text></flux:card>
@empty <flux:text>No service changes recorded.</flux:text> @endforelse
{{ $events->links() }}
</section>
</div>
</x-pages::settings.layout>
</section>
</x-layouts::app>
