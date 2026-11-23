<x-layouts::app title="Meter Readings">
<div class="provider-page w-full min-w-0 space-y-6">
<x-page-header title="Meter Readings" />

        @can('permission', 'connections.view')
            <section data-meter-reading-summary class="grid w-full gap-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_2.5fr]">
                <flux:card class="min-h-40 flex flex-col justify-center gap-2 text-center"><flux:heading level="2" size="sm">{{ __('Recorded readings') }}</flux:heading><flux:text class="text-3xl font-semibold">{{ $recordedReadingCount }}</flux:text></flux:card>
                <flux:card class="min-h-40 flex flex-col justify-center gap-2 text-center"><flux:heading level="2" size="sm">{{ __('Active connections') }}</flux:heading><flux:text class="text-3xl font-semibold">{{ $activeConnectionCount }}</flux:text></flux:card>
                <flux:card class="min-h-40 flex flex-col justify-center gap-2 text-center"><flux:heading level="2" size="sm">{{ __('Not Active connections') }}</flux:heading><flux:text class="text-3xl font-semibold">{{ $inactiveConnectionCount }}</flux:text></flux:card>
                <x-dashboard-chart compact class="min-h-40 min-w-0" :title="__('Water consumption')" :description="__('Total metered usage across your provider’s connections by reading month.')" :data="$consumptionTrend" :series="['consumption' => __('Consumption')]" unit="m3" />
            </section>

            <section id="connections" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <flux:heading level="2" size="lg">{{ __('Connections') }}</flux:heading>
                    @can('permission', 'connections.manage')
                        <flux:modal.trigger name="create-reading"><flux:button variant="primary">{{ __('Record reading') }}</flux:button></flux:modal.trigger>
                    @endcan
                </div>
                <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <table data-mobile-records role="table" class="min-w-full divide-y divide-zinc-200 text-left text-sm dark:divide-zinc-700">
                        <thead role="rowgroup" class="bg-brand-surface text-brand-ink dark:bg-zinc-800 dark:text-white"><tr role="row"><th role="columnheader" scope="col" class="px-4 py-3">{{ __('Connection') }}</th><th role="columnheader" scope="col" class="px-4 py-3">{{ __('Consumer') }}</th><th role="columnheader" scope="col" class="px-4 py-3">{{ __('Meter') }}</th><th role="columnheader" scope="col" class="px-4 py-3">{{ __('Status') }}</th></tr></thead>
                        <tbody role="rowgroup" class="divide-y divide-zinc-200 dark:divide-zinc-700">
                            @forelse ($connections as $connection)
                                <tr role="row"><td role="cell" data-card-field="identity" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Connection') }}</span>{{ $connection->number }}</td><td role="cell" data-card-field="full" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Consumer') }}</span>{{ $connection->consumer->name }}</td><td role="cell" data-card-field="short" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Meter') }}</span>{{ $connection->meter_number }}</td><td role="cell" data-card-field="status" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Status') }}</span>{{ ucfirst($connection->status) }}</td></tr>
                            @empty
                                <tr data-card-empty role="row"><td role="cell" colspan="4" class="px-4 py-8 text-center">{{ __('No connections yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $connections->links() }}
                @can('permission', 'connections.manage')
                    <x-form-modal name="create-reading" :title="__('Record meter reading')" :action="route('provider.readings.store')" :submit-label="__('Save reading')">
                        <div class="space-y-4">
                            <flux:select name="connection_id" :label="__('Connection')" required>
                                <option value="">{{ __('Choose connection') }}</option>
                                @foreach ($connectionChoices as $connection)
                                    <option value="{{ $connection->id }}" @selected(old('_form') === 'create-reading' && old('connection_id') == $connection->id)>{{ $connection->number }} · {{ $connection->consumer->name }}</option>
                                @endforeach
                            </flux:select>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <flux:input name="period_month" type="month" :value="old('_form') === 'create-reading' ? old('period_month') : null" :label="__('Billing month')" required />
                                <flux:input placeholder="e.g. 115.500" name="current_reading" type="number" step="0.001" min="0" :value="old('_form') === 'create-reading' ? old('current_reading') : null" :label="__('Reading')" required />
                            </div>
                        </div>
                    </x-form-modal>
                @endcan
            </section>
        @endcan

@include('provider.reading-history')
</div>
</x-layouts::app>
