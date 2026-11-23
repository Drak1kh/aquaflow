<x-layouts::app :title="$section === 'settings' ? 'Profile Settings' : ($section === 'balances' ? 'Outstanding Balance Management' : 'Reports')">
    <div class="provider-page w-full min-w-0 space-y-6">
        <x-page-header :title="$section === 'settings' ? 'Profile Settings' : ($section === 'balances' ? 'Outstanding Balance Management' : 'Reports')" />

        @if ($section === 'settings')
            <form method="POST" action="{{ route('provider.profile') }}" class="space-y-4">
                @csrf @method('PUT')
                @foreach (['name' => ['Provider name', 'text'], 'address' => ['Office address', 'text'], 'phone' => ['Contact number', 'tel'], 'email' => ['Contact email', 'email'], 'due_days' => ['Due days after month end', 'number'], 'grace_days' => ['Grace period (days)', 'number'], 'late_fee' => ['Late fee (PHP)', 'number']] as $field => [$label, $type])
                    <flux:input :placeholder="match ($field) { 'name' => 'Enter the provider name', 'address' => 'Enter the office address', 'phone' => 'e.g. 09123456789', 'email' => 'e.g. office@example.com', 'due_days' => 'e.g. 14', 'grace_days' => 'e.g. 7', 'late_fee' => 'e.g. 20.00' }" :name="$field" :value="old($field, $provider->$field)" :label="$label" :type="$type" :inputmode="$field === 'phone' ? 'numeric' : null" :pattern="$field === 'phone' ? '[0-9]*' : null" :min="$type === 'number' ? 0 : null" :step="$field === 'late_fee' ? '0.01' : ($type === 'number' ? '1' : null)" :required="in_array($field, ['name', 'due_days'])" />
                @endforeach
                <flux:text>Due days are counted after the end of the billing month. Water rates are configured under Billing.</flux:text>
                <flux:button type="submit" variant="primary">Save settings</flux:button>
            </form>
        @else
            @if ($section === 'balances')
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <flux:text>Review unpaid bills before starting a service action. Balances shown here are bill-specific.</flux:text>
                    <flux:button :href="route('provider.service.index')">Disconnection &amp; Reconnection</flux:button>
                </div>
                <div data-mobile-kpis class="grid gap-4 sm:grid-cols-3">
                    <flux:card><flux:text>Outstanding balance</flux:text><flux:heading class="tabular-nums" level="2">₱{{ bcadd((string) $outstanding, '0', 2) }}</flux:heading></flux:card>
                    <flux:card><flux:text>Unpaid bills</flux:text><flux:heading class="tabular-nums" level="2">{{ $billCount }}</flux:heading></flux:card>
                    <flux:card><flux:text>Overdue bills</flux:text><flux:heading class="tabular-nums" level="2">{{ $overdueBillCount }}</flux:heading></flux:card>
                </div>
            @endif

            <form method="GET" class="flex flex-wrap items-end gap-3">
                <flux:input name="month" type="month" label="Billing month" :value="request('month')" />
                <flux:input placeholder="Search by consumer name or account number" name="search" label="Consumer name or account" :value="request('search')" />
                @if ($section === 'reports')
                    <flux:input placeholder="Start date" name="from" type="date" label="From" :value="request('from')" />
                    <flux:input placeholder="End date" name="to" type="date" label="To" :value="request('to')" />
                @endif
                @if ($section === 'balances')
                    <flux:select name="overdue" label="Balance status"><option value="0">All unpaid</option><option value="1" @selected(request('overdue') === '1')>Overdue only</option></flux:select>
                @endif
                <flux:button type="submit">Filter</flux:button>
            </form>

            @if ($section === 'reports')
                <flux:card>
                    <flux:text>Bills generated: {{ $billCount }}</flux:text>
                    <flux:text>Billed: ₱{{ bcadd($billedTotal, '0', 2) }}</flux:text>
                    <flux:text>Verified collections: ₱{{ $collected }}</flux:text>
                    <flux:text>Consumption: {{ $consumption }} m&sup3;</flux:text>
                </flux:card>
            @endif

            @if ($section === 'balances')
                <flux:heading level="2">Bills requiring attention</flux:heading>
                <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <table data-mobile-records role="table" class="min-w-full divide-y divide-zinc-200 text-left text-sm dark:divide-zinc-700">
                        <thead role="rowgroup" class="bg-brand-surface text-brand-ink dark:bg-zinc-800 dark:text-white"><tr role="row"><th role="columnheader" scope="col" class="px-4 py-3">Name</th><th role="columnheader" scope="col" class="px-4 py-3">Account</th><th role="columnheader" scope="col" class="px-4 py-3">Meter</th><th role="columnheader" scope="col" class="px-4 py-3">Bill</th><th role="columnheader" scope="col" class="px-4 py-3">Due date</th><th role="columnheader" scope="col" class="px-4 py-3 text-right">Remaining</th><th role="columnheader" scope="col" class="px-4 py-3">Penalty</th><th role="columnheader" scope="col" class="px-4 py-3">Status</th></tr></thead>
                        <tbody role="rowgroup" class="divide-y divide-zinc-200 dark:divide-zinc-700">
                            @forelse ($bills as $bill)
                                @php($paymentStatus = $bill->paymentStatus())
                                @php($statusColor = match ($paymentStatus) { 'Overdue' => 'red', 'Partially Paid' => 'yellow', 'Unpaid' => 'zinc', default => 'zinc' })
                                <tr role="row">
                                    <td role="cell" data-card-field="identity" class="px-4 py-3 font-medium"><span class="mobile-field-label" aria-hidden="true">{{ __('Name') }}</span>{{ $bill->consumer->name }}</td>
                                    <td role="cell" data-card-field="full" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Account') }}</span>{{ $bill->consumer->account_number }}</td>
                                    <td role="cell" data-card-field="short" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Meter') }}</span>{{ $bill->connection?->meter_number ?? '-' }}</td>
                                    <td role="cell" data-card-field="full" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Bill') }}</span><a href="{{ route('bills.print', $bill) }}" data-document-preview class="font-medium text-brand-primary focus-visible:outline-2 focus-visible:outline-offset-2 dark:text-brand-aqua">{{ $bill->number }}</a></td>
                                    <td role="cell" data-card-field="short" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Due date') }}</span>{{ $bill->due_at->format('M d, Y') }}</td>
                                    <td role="cell" data-card-field="short" class="px-4 py-3 text-right font-medium tabular-nums"><span class="mobile-field-label" aria-hidden="true">{{ __('Remaining') }}</span>₱{{ $bill->balance() }}</td>
                                    <td role="cell" data-card-field="full" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Penalty') }}</span><span class="tabular-nums">₱{{ $bill->late_fee }}</span>@if (!$bill->late_fee_applied_at && bccomp($lateFee, '0', 2) > 0 && $bill->due_at->copy()->addDays($graceDays)->isBefore(today()))<form class="mt-2" method="POST" action="{{ route('provider.bills.penalty', $bill) }}">@csrf<flux:button type="submit">{{ __('Apply eligible penalty') }}</flux:button></form>@endif</td>
                                    <td role="cell" data-card-field="status" class="px-4 py-3"><span class="mobile-field-label" aria-hidden="true">{{ __('Status') }}</span><flux:badge :color="$statusColor">{{ $paymentStatus }}</flux:badge></td>
                                </tr>
                            @empty
                                <tr data-card-empty role="row"><td role="cell" colspan="8" class="px-4 py-8 text-center">No bills match these filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <flux:heading level="2">Outstanding: ₱{{ bcadd((string) $outstanding, '0', 2) }}</flux:heading>
                @foreach ($bills as $bill)
                    @if (bccomp($bill->balance(), '0', 2) > 0)
                        <flux:card class="space-y-4">
                            <div class="flex flex-wrap items-start justify-between gap-3"><div><flux:heading level="2">{{ $bill->consumer->name }}</flux:heading><flux:text>Account {{ $bill->consumer->account_number }} &middot; Meter {{ $bill->connection?->meter_number ?? '-' }}</flux:text></div><flux:badge>{{ ucfirst(str_replace('_', ' ', $bill->paymentStatus())) }}</flux:badge></div>
                            <div class="grid gap-3 text-sm sm:grid-cols-4"><div><flux:text>Bill</flux:text><a href="{{ route('bills.print', $bill) }}" data-document-preview class="text-brand-primary focus-visible:outline-2 focus-visible:outline-offset-2 dark:text-brand-aqua">{{ $bill->number }}</a></div><div><flux:text>Due date</flux:text><flux:text>{{ $bill->due_at->format('M d, Y') }}</flux:text></div><div><flux:text>Remaining</flux:text><flux:text class="tabular-nums">₱{{ $bill->balance() }}</flux:text></div><div><flux:text>Penalty ₱{{ $bill->late_fee }}</flux:text></div></div>
                        </flux:card>
                    @endif
                @endforeach
                @if ($bills->isEmpty())<flux:text>No bills match these filters.</flux:text>@endif
            @endif
            {{ $bills->links() }}
        @endif
    </div>
</x-layouts::app>
