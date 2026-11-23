@php($consumerIndexUrl = $previewedConsumer ? request()->fullUrlWithQuery(['preview_consumer' => null, 'edit_consumer' => null, 'portal_consumer' => null, 'delete_consumer' => null, 'period' => null]) : null)
<x-layouts::app title="Consumer Management" :breadcrumbs="$previewedConsumer ? [['label' => __('Consumer Management'), 'href' => $consumerIndexUrl], ['label' => $previewedConsumer->name], ['label' => $previewedConsumer->account_number]] : []">
<div class="provider-page w-full min-w-0 space-y-6">
@if ($previewedConsumer)
    @php($consumerDetailUrl = request()->fullUrlWithQuery(['period' => null]))
    <x-page-header :title="__('Client history')" />
@else
    <x-page-header title="Consumer Management" />

<form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end"><flux:input placeholder="Search by consumer name or account number" name="search" label="Search consumer name or account" :value="request('search')" /><flux:button type="submit">Search</flux:button></form>
        @can('permission', 'consumers.view')
            <section id="consumers" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3"><flux:heading level="2" size="lg">{{ __('Consumers') }}</flux:heading><flux:badge color="blue">{{ $consumers->total() }}</flux:badge></div>
                    @can('permission', 'consumers.manage')
                        <flux:modal.trigger name="create-consumer"><flux:button variant="primary" icon="plus">{{ __('Register consumer') }}</flux:button></flux:modal.trigger>
                    @endcan
                </div>
                <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <table data-mobile-records role="table" class="min-w-full divide-y divide-zinc-200 text-left text-sm dark:divide-zinc-700">
                        <thead role="rowgroup" class="bg-brand-surface text-brand-ink dark:bg-zinc-800 dark:text-white"><tr role="row"><th role="columnheader" scope="col" class="px-4 py-3">{{ __('Account') }}</th><th role="columnheader" scope="col" class="px-4 py-3">{{ __('Consumer') }}</th><th role="columnheader" scope="col" class="px-4 py-3">{{ __('Contact') }}</th><th role="columnheader" scope="col" class="px-4 py-3">{{ __('Service address') }}</th><th role="columnheader" scope="col" class="px-4 py-3">{{ __('Connection') }}</th><th role="columnheader" scope="col" class="px-4 py-3">{{ __('Portal') }}</th><th role="columnheader" scope="col" class="px-4 py-3">{{ __('Status') }}</th><th role="columnheader" scope="col" class="px-4 py-3">{{ __('Actions') }}</th></tr></thead>
                        <tbody role="rowgroup" class="divide-y divide-zinc-200 dark:divide-zinc-700">
                            @forelse ($consumers as $consumer)
                                <tr role="row">
                                    <td role="cell" data-card-field="identity" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Account') }}</span><a href="{{ request()->fullUrlWithQuery(['preview_consumer' => $consumer->id, 'edit_consumer' => null, 'portal_consumer' => null, 'delete_consumer' => null]) }}" class="font-medium text-zinc-800 no-underline hover:text-zinc-950 focus-visible:outline-2 focus-visible:outline-offset-2 dark:text-white dark:hover:text-zinc-100">{{ $consumer->account_number }}</a></td>
                                    <td role="cell" data-card-field="full" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Consumer') }}</span><a href="{{ request()->fullUrlWithQuery(['preview_consumer' => $consumer->id, 'edit_consumer' => null, 'portal_consumer' => null, 'delete_consumer' => null]) }}" class="font-medium text-zinc-800 no-underline hover:text-zinc-950 focus-visible:outline-2 focus-visible:outline-offset-2 dark:text-white dark:hover:text-zinc-100">{{ $consumer->name }}</a></td>
                                    <td role="cell" data-card-field="full" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Contact') }}</span>{{ $consumer->phone }}<br>{{ $consumer->email }}</td><td role="cell" data-card-field="full" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Service address') }}</span>{{ $consumer->address }}</td><td role="cell" data-card-field="short" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Connection') }}</span>@forelse ($consumer->connections as $connection)<div>{{ $connection->number }} · {{ $connection->meter_number }}</div><div class="text-sm text-zinc-500 dark:text-zinc-400">{{ $connection->installed_at?->format('M d, Y') ?? __('Installation date not recorded') }}</div>@empty — @endforelse</td>
                                    <td role="cell" data-card-field="short" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Portal') }}</span>{{ $consumer->portalUser ? __('Active') : __('Not activated') }}</td>
                                    <td role="cell" data-card-field="status" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Status') }}</span><flux:badge :color="$consumer->is_active ? 'green' : 'zinc'">{{ $consumer->is_active ? __('Active') : __('Inactive') }}</flux:badge></td>
                                    <td role="cell" data-card-field="actions" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Actions') }}</span>
                                        <flux:dropdown position="bottom" align="end">
                                            <flux:button icon="ellipsis-vertical" variant="ghost" aria-label="{{ __('Consumer actions') }}" />
                                            <flux:menu>
                                                <flux:menu.item class="text-zinc-800 dark:text-white" :href="request()->fullUrlWithQuery(['preview_consumer' => $consumer->id, 'edit_consumer' => null, 'portal_consumer' => null, 'delete_consumer' => null])">{{ __('View') }}</flux:menu.item>
                                                @can('permission', 'consumers.manage')
                                                <flux:menu.item class="text-zinc-800 dark:text-white" :href="request()->fullUrlWithQuery(['edit_consumer' => $consumer->id, 'portal_consumer' => null, 'delete_consumer' => null])">{{ __('Edit') }}</flux:menu.item>
                                                @if (! $consumer->portalUser)
                                                    <flux:menu.item :href="request()->fullUrlWithQuery(['portal_consumer' => $consumer->id, 'edit_consumer' => null, 'delete_consumer' => null])">{{ __('Activate portal') }}</flux:menu.item>
                                                @else
                                                    <form method="POST" action="{{ route('provider.consumers.password-reset', $consumer) }}">
                                                        @csrf
                                                        <flux:menu.item as="button" type="submit">{{ __('Send password reset link') }}</flux:menu.item>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('provider.consumers.status', $consumer) }}">
                                                    @csrf @method('PATCH')
                                                    <flux:menu.item as="button" type="submit">{{ $consumer->is_active ? __('Deactivate') : __('Activate') }}</flux:menu.item>
                                                </form>
                                                <flux:menu.item variant="danger" :href="request()->fullUrlWithQuery(['delete_consumer' => $consumer->id, 'edit_consumer' => null, 'portal_consumer' => null])">{{ __('Delete account') }}</flux:menu.item>
                                                @endcan
                                            </flux:menu>
                                        </flux:dropdown>
                                    </td>
                                </tr>
                            @empty
                                <tr data-card-empty role="row"><td role="cell" colspan="8" class="px-4 py-8 text-center">{{ __('Register a consumer to begin.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $consumers->links() }}
                @can('permission', 'consumers.manage')
                    <x-form-modal name="create-consumer" :title="__('Register consumer')" :action="route('provider.consumers.store')" :submit-label="__('Register consumer')">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <flux:input placeholder="ACC-001" name="account_number" :value="old('_form') === 'create-consumer' ? old('account_number') : null" :label="__('Account number (leave blank to generate)')" />
                            <flux:input placeholder="Enter the full name" name="name" :value="old('_form') === 'create-consumer' ? old('name') : null" :label="__('Full name')" required />
                            <flux:input placeholder="e.g. consumer@example.com" name="email" type="email" :value="old('_form') === 'create-consumer' ? old('email') : null" :label="__('Email')" />
                            <flux:input placeholder="e.g. 09123456789" name="phone" type="tel" inputmode="numeric" pattern="[0-9]*" :value="old('_form') === 'create-consumer' ? old('phone') : null" :label="__('Phone')" />
                            <div class="sm:col-span-2"><flux:input placeholder="House number, street, barangay, city" name="address" :value="old('_form') === 'create-consumer' ? old('address') : null" :label="__('Service address')" required /></div>
                            <flux:input placeholder="CN-001" name="number" :value="old('_form') === 'create-consumer' ? old('number') : null" :label="__('Connection number (leave blank to generate)')" />
                            <flux:input placeholder="MTR-001" name="meter_number" :value="old('_form') === 'create-consumer' ? old('meter_number') : null" :label="__('Meter number (leave blank to generate)')" />
                            <flux:input class="sm:col-span-2" name="installed_at" type="date" :value="old('_form') === 'create-consumer' ? old('installed_at') : null" :label="__('Installation date (optional)')" />
                        </div>
                    </x-form-modal>
                    @foreach ($selectedConsumer && request('edit_consumer') ? [$selectedConsumer] : [] as $consumer)
                        <x-form-modal :open="true" :name="'edit-consumer-'.$consumer->id" title="Edit consumer" :action="route('provider.consumers.update', $consumer)" method="PUT" submit-label="Save">
                            @php($editingConnection = $consumer->connections->first())
                            <div class="grid gap-4 sm:grid-cols-2">
                                <flux:input placeholder="ACC-001" name="account_number" :value="old('_form') === 'edit-consumer-'.$consumer->id ? old('account_number') : $consumer->account_number" :label="__('Account number (leave blank to generate)')" />
                                <flux:input placeholder="Enter the full name" name="name" :value="old('_form') === 'edit-consumer-'.$consumer->id ? old('name') : $consumer->name" :label="__('Full name')" required />
                                <flux:input placeholder="e.g. consumer@example.com" name="email" type="email" :value="old('_form') === 'edit-consumer-'.$consumer->id ? old('email') : $consumer->email" :label="__('Email')" />
                                <flux:input placeholder="e.g. 09123456789" name="phone" type="tel" inputmode="numeric" pattern="[0-9]*" :value="old('_form') === 'edit-consumer-'.$consumer->id ? old('phone') : $consumer->phone" :label="__('Phone')" />
                                <div class="sm:col-span-2"><flux:input placeholder="House number, street, barangay, city" name="address" :value="old('_form') === 'edit-consumer-'.$consumer->id ? old('address') : $consumer->address" :label="__('Service address')" required /></div>
                                @if ($editingConnection)
                                    <input type="hidden" name="connection_id" value="{{ $editingConnection->id }}">
                                @endif
                                <flux:input placeholder="CN-001" name="number" :value="old('_form') === 'edit-consumer-'.$consumer->id ? old('number') : $editingConnection?->number" :label="__('Connection number (leave blank to generate)')" />
                                <flux:input placeholder="MTR-001" name="meter_number" :value="old('_form') === 'edit-consumer-'.$consumer->id ? old('meter_number') : $editingConnection?->meter_number" :label="__('Meter number (leave blank to generate)')" />
                                <flux:input class="sm:col-span-2" name="installed_at" type="date" :value="old('_form') === 'edit-consumer-'.$consumer->id ? old('installed_at') : $editingConnection?->installed_at?->format('Y-m-d')" :label="__('Installation date (optional)')" />
                            </div>
                        </x-form-modal>
                    @endforeach
                    @foreach ($selectedConsumer && request('portal_consumer') && !$selectedConsumer->portalUser ? [$selectedConsumer] : [] as $consumer)
                        <x-form-modal :open="true" :name="'activate-portal-'.$consumer->id" :title="__('Activate portal access')" :description="$consumer->name.' · '.$consumer->account_number" :action="route('provider.consumers.portal', $consumer)" :submit-label="__('Activate portal')">
                            <div class="space-y-4">
                                <flux:input placeholder="e.g. consumer@example.com" name="email" type="email" :value="old('_form') === 'activate-portal-'.$consumer->id ? old('email') : $consumer->email" :label="__('Login email')" required />
                                <flux:input placeholder="Enter a temporary password (at least 12 characters)" name="password" type="password" :label="__('Temporary password')" required autocomplete="new-password" />
                            </div>
                        </x-form-modal>
                    @endforeach
                    @foreach ($selectedConsumer && request('delete_consumer') == $selectedConsumer->id ? [$selectedConsumer] : [] as $consumer)
                        <x-form-modal :open="true" :name="'delete-consumer-'.$consumer->id" :title="__('Permanently delete account')" :description="__('This permanently deletes the consumer, portal login, connections, billing, payments, and support history. This cannot be undone.')" :action="route('provider.consumers.destroy', $consumer)" method="DELETE" :submit-label="__('Delete account')" variant="danger">
                            <flux:text>{{ $consumer->name }} · {{ $consumer->account_number }}</flux:text>
                            <flux:input name="account_number" :label="__('Type :account to confirm', ['account' => $consumer->account_number])" :value="old('_form') === 'delete-consumer-'.$consumer->id ? old('account_number') : null" autocomplete="off" required />
                        </x-form-modal>
                    @endforeach
                @endcan
            </section>
        @endcan
@endif
@if ($previewedConsumer)
    @can('permission', 'consumers.view')
        <section id="consumer-details" class="space-y-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <flux:card><flux:text>{{ __('Contact') }}</flux:text><div class="mt-2 text-sm [overflow-wrap:anywhere]">{{ $previewedConsumer->phone ?: __('Not recorded') }}<br>{{ $previewedConsumer->email ?: __('Not recorded') }}</div></flux:card>
                <flux:card><flux:text>{{ __('Service address') }}</flux:text><div class="mt-2 text-sm [overflow-wrap:anywhere]">{{ $previewedConsumer->address }}</div></flux:card>
                <flux:card><flux:text>{{ __('Account status') }}</flux:text><div class="mt-2"><flux:badge :color="$previewedConsumer->is_active ? 'green' : 'zinc'">{{ $previewedConsumer->is_active ? __('Active') : __('Inactive') }}</flux:badge></div><flux:text class="mt-2 text-sm">{{ $previewedConsumer->portalUser ? __('Portal active') : __('Portal not activated') }}</flux:text></flux:card>
            </div>
            @if (auth()->user()->can('billing.view') || $latestConsumerActivity)
                <div class="grid gap-4 sm:grid-cols-2">
                    @can('permission', 'billing.view')
                        <flux:card><flux:text>{{ __('Outstanding balance') }}</flux:text><flux:heading class="mt-2 tabular-nums" level="2">₱{{ number_format((float) $consumerOutstanding, 2) }}</flux:heading><flux:text class="mt-1 text-sm">{{ __('Across all unpaid bills') }}</flux:text></flux:card>
                    @endcan
                    @if ($latestConsumerActivity)
                        <flux:card><flux:text>{{ __('Latest activity') }}</flux:text><flux:heading class="mt-2" level="2">{{ $latestConsumerActivity['type'] }}</flux:heading><flux:text class="mt-1 text-sm">{{ $latestConsumerActivity['date']->format('M d, Y') }}</flux:text></flux:card>
                    @endif
                </div>
            @endif
            @can('permission', 'connections.view')
                <section class="space-y-3"><flux:heading size="base">{{ __('Connections') }}</flux:heading><div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700"><table data-mobile-records role="table" class="min-w-full divide-y divide-zinc-200 text-left text-sm dark:divide-zinc-700"><thead role="rowgroup"><tr role="row"><th role="columnheader" class="px-4 py-3">{{ __('Connection') }}</th><th role="columnheader" class="px-4 py-3">{{ __('Meter') }}</th><th role="columnheader" class="px-4 py-3">{{ __('Installed') }}</th><th role="columnheader" class="px-4 py-3">{{ __('Status') }}</th></tr></thead><tbody role="rowgroup" class="divide-y divide-zinc-200 dark:divide-zinc-700">@forelse ($previewedConsumer->connections as $connection)<tr role="row"><td role="cell" data-card-field="identity" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Connection') }}</span>{{ $connection->number }}</td><td role="cell" data-card-field="short" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Meter') }}</span>{{ $connection->meter_number }}</td><td role="cell" data-card-field="short" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Installed') }}</span>{{ $connection->installed_at?->format('M d, Y') ?? __('Not recorded') }}</td><td role="cell" data-card-field="status" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Status') }}</span>{{ ucfirst(str_replace('_', ' ', $connection->status ?? 'unknown')) }}</td></tr>@empty<tr data-card-empty role="row"><td role="cell" colspan="4" class="px-4 py-3">{{ __('No connections recorded.') }}</td></tr>@endforelse</tbody></table></div></section>
            @endcan
            @if (auth()->user()->can('connections.view') || auth()->user()->can('billing.view') || auth()->user()->can('payments.view'))
                <section class="space-y-3">
                    <div class="flex flex-wrap items-end justify-between gap-3"><flux:heading size="base">{{ __('Monthly account report') }}</flux:heading><form method="GET" class="flex items-end gap-2"><input type="hidden" name="preview_consumer" value="{{ $previewedConsumer->id }}"><flux:input name="period" type="month" :label="__('Month')" :value="request('period')" /><flux:button type="submit">{{ __('Filter') }}</flux:button>@if (request()->filled('period'))<flux:button :href="$consumerDetailUrl" variant="ghost">{{ __('Clear') }}</flux:button>@endif</form></div>
                    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700"><table data-mobile-records role="table" class="min-w-full divide-y divide-zinc-200 text-left text-sm dark:divide-zinc-700"><thead role="rowgroup"><tr role="row"><th role="columnheader" rowspan="2" scope="col" class="px-4 py-3">{{ __('Month') }}</th><th role="columnheader" colspan="2" scope="colgroup" class="px-4 py-3 text-center">{{ __('Usage details') }}</th><th role="columnheader" colspan="5" scope="colgroup" class="px-4 py-3 text-center">{{ __('Amount details') }}</th><th role="columnheader" colspan="2" scope="colgroup" class="px-4 py-3 text-center">{{ __('Payment details') }}</th><th role="columnheader" rowspan="2" scope="col" class="px-4 py-3">{{ __('Status') }}</th></tr><tr role="row"><th role="columnheader" scope="col" class="px-4 py-3">{{ __('Meters') }}</th><th role="columnheader" scope="col" class="px-4 py-3 text-right">{{ __('Usage (m³)') }}</th><th role="columnheader" scope="col" class="px-4 py-3">{{ __('Bills') }}</th><th role="columnheader" scope="col" class="px-4 py-3">{{ __('Due dates') }}</th><th role="columnheader" scope="col" class="px-4 py-3 text-right">{{ __('Total') }}</th><th role="columnheader" scope="col" class="px-4 py-3 text-right">{{ __('Paid') }}</th><th role="columnheader" scope="col" class="px-4 py-3 text-right">{{ __('Balance') }}</th><th role="columnheader" scope="col" class="px-4 py-3 text-right">{{ __('Pending') }}</th><th role="columnheader" scope="col" class="px-4 py-3 text-right">{{ __('Rejected') }}</th></tr></thead><tbody role="rowgroup" class="divide-y divide-zinc-200 dark:divide-zinc-700">@forelse ($monthlyReports as $report)@php($bills = $report['bills'])<tr role="row"><td role="cell" data-card-field="identity" class="px-4 py-3 whitespace-nowrap"><span class="mobile-field-label" aria-hidden="true">{{ __('Month') }}</span>{{ $report['period']->format('M Y') }}</td><td role="cell" data-card-field="full" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Usage details · Meters') }}</span>{{ implode(', ', $report['meters']) }}</td><td role="cell" data-card-field="short" class="px-4 py-3 text-right tabular-nums"><span class="mobile-field-label" aria-hidden="true">{{ __('Usage details · Usage (m³)') }}</span>{{ $report['usage'] }} m³</td><td role="cell" data-card-field="full" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Amount details · Bills') }}</span>@forelse ($bills as $bill)<a href="{{ route('bills.print', $bill) }}" data-document-preview class="block aquaflow-plain-link">{{ $bill->number }}</a>@empty@if ($report['has_payment_activity'])—@else<span class="text-zinc-500 dark:text-zinc-400">{{ __('Bill pending') }}</span>@endif@endforelse</td><td role="cell" data-card-field="full" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Amount details · Due dates') }}</span>@forelse ($bills as $bill)<span class="block whitespace-nowrap">{{ $bill->due_at->format('M d, Y') }}</span>@empty—@endforelse</td><td role="cell" data-card-field="short" class="px-4 py-3 text-right tabular-nums"><span class="mobile-field-label" aria-hidden="true">{{ __('Amount details · Total') }}</span>@if ($bills->isNotEmpty())₱{{ number_format((float) $report['total'], 2) }}@else—@endif</td><td role="cell" data-card-field="short" class="px-4 py-3 text-right tabular-nums"><span class="mobile-field-label" aria-hidden="true">{{ __('Amount details · Paid') }}</span>@if ($bills->isNotEmpty())₱{{ number_format((float) $report['paid'], 2) }}@else—@endif</td><td role="cell" data-card-field="short" class="px-4 py-3 text-right tabular-nums"><span class="mobile-field-label" aria-hidden="true">{{ __('Amount details · Balance') }}</span>@if ($bills->isNotEmpty())₱{{ number_format((float) $report['balance'], 2) }}@else—@endif</td><td role="cell" data-card-field="short" class="px-4 py-3 text-right tabular-nums"><span class="mobile-field-label" aria-hidden="true">{{ __('Payment details · Pending') }}</span>{{ $report['pending_count'] ? $report['pending_count'].' '.__('pending') : '—' }}</td><td role="cell" data-card-field="short" class="px-4 py-3 text-right tabular-nums"><span class="mobile-field-label" aria-hidden="true">{{ __('Payment details · Rejected') }}</span>{{ $report['rejected_count'] ? $report['rejected_count'].' '.__('rejected') : '—' }}</td><td role="cell" data-card-field="status" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Status') }}</span><flux:badge :color="$report['status_color']">{{ $report['status'] }}</flux:badge></td></tr>@empty<tr data-card-empty role="row"><td role="cell" colspan="11" class="px-4 py-8 text-center">{{ __('No monthly records match this filter.') }}</td></tr>@endforelse</tbody></table></div>
                </section>
            @endif
        </section>
    @endcan
@endif


</div>
</x-layouts::app>
