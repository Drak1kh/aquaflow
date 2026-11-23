<x-layouts::app title="Water Consumption Reports">
<div class="provider-page w-full min-w-0 space-y-6">
<x-page-header title="Water Consumption Reports" description="Compare usage with the preceding recorded period. Review flags indicate usage at least twice, or at most half, the prior nonzero usage." />

<form method="GET" class="flex flex-wrap items-end gap-3">
    <flux:input name="month" type="month" label="Billing month" :value="request('month')" />
    <flux:input placeholder="Search by consumer name or account number" name="search" label="Consumer or account" :value="request('search')" />
    <flux:button type="submit">Review consumption</flux:button>
</form>
<div class="overflow-x-auto"><table data-mobile-records role="table" class="w-full text-left text-sm"><thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col" class="p-3">Consumer / meter</th><th role="columnheader" scope="col" class="p-3">Period</th><th role="columnheader" scope="col" class="p-3">Consumption m³</th><th role="columnheader" scope="col" class="p-3">Previous period m³</th><th role="columnheader" scope="col" class="p-3">Review</th></tr></thead><tbody role="rowgroup">
@forelse ($rows as $row)<tr role="row"><td role="cell" data-card-field="identity" class="p-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Consumer / meter') }}</span>{{ $row['reading']->connection->consumer->name }} · {{ $row['reading']->connection->meter_number }}</td><td role="cell" data-card-field="short" class="p-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Period') }}</span>{{ $row['reading']->period_month->format('M Y') }}</td><td role="cell" data-card-field="full" class="p-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Consumption m³') }}</span>{{ $row['usage'] }}</td><td role="cell" data-card-field="short" class="p-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Previous period m³') }}</span>{{ $row['prior'] ?? '—' }}</td><td role="cell" data-card-field="status" class="p-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Review') }}</span>{{ $row['flag'] }}</td></tr>
@empty <tr data-card-empty role="row"><td role="cell" class="p-3" colspan="5">No readings found.</td></tr> @endforelse
</tbody></table></div>
{{ $readings->links() }}
</div>
</x-layouts::app>
