<x-layouts::app title="My Bills">
<div class="client-page w-full min-w-0 space-y-6">
<x-page-header title="My Bills" :description="$consumer->account_number" />

<div data-mobile-kpis class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <flux:card><flux:text>Outstanding balance</flux:text><flux:heading level="2" size="xl" class="mt-2 tabular-nums">₱{{ number_format((float) $billSummary->outstanding, 2) }}</flux:heading></flux:card>
    <flux:card><flux:text>Pending bills</flux:text><flux:heading level="2" size="xl" class="mt-2 tabular-nums">{{ $billSummary->pending_count }}</flux:heading></flux:card>
    <flux:card><flux:text>Unpaid bills</flux:text><flux:heading level="2" size="xl" class="mt-2 tabular-nums">{{ $billSummary->unpaid_count }}</flux:heading></flux:card>
    <flux:card><flux:text>Paid bills</flux:text><flux:heading level="2" size="xl" class="mt-2 tabular-nums">{{ $billSummary->paid_count }}</flux:heading></flux:card>
</div>

<div role="region" aria-label="My bills" tabindex="0" class="overflow-x-auto rounded-xl border border-zinc-200 bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary dark:border-zinc-700 dark:bg-zinc-900">
    <table class="min-w-full divide-y divide-zinc-200 text-left text-sm dark:divide-zinc-700">
        <caption class="sr-only">Your bill history and remaining balances</caption>
        <thead class="bg-brand-surface text-brand-ink dark:bg-zinc-800 dark:text-white">
            <tr>
                <th scope="col" class="px-4 py-3 font-medium whitespace-nowrap">Bill number</th>
                <th scope="col" class="px-4 py-3 font-medium whitespace-nowrap">Billing period</th>
                <th scope="col" class="px-4 py-3 text-right font-medium whitespace-nowrap">Consumption</th>
                <th scope="col" class="px-4 py-3 text-right font-medium whitespace-nowrap">Total</th>
                <th scope="col" class="px-4 py-3 font-medium whitespace-nowrap">Due date</th>
                <th scope="col" class="px-4 py-3 text-right font-medium whitespace-nowrap">Remaining balance</th>
                <th scope="col" class="px-4 py-3 font-medium whitespace-nowrap">Status</th>
                <th scope="col" class="px-4 py-3 font-medium">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
            @forelse ($bills as $bill)
                @php
                    $balance = $bill->balance();
                    $status = $bill->paymentStatus();
                    $status = ! in_array($status, ['Void', 'Paid'], true) && $bill->has_pending_payment ? 'Pending' : $status;
                    $statusColor = match ($status) { 'Paid' => 'green', 'Pending' => 'blue', 'Partially Paid', 'Unpaid' => 'yellow', 'Overdue' => 'red', default => 'zinc' };
                @endphp
                <tr>
                    <td class="px-4 py-3 font-medium whitespace-nowrap">{{ $bill->number }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-zinc-500 dark:text-zinc-400">{{ $bill->period_month->format('M Y') }}</td>
                    <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ $bill->consumption }} m³</td>
                    <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">₱{{ number_format((float) $bill->total, 2) }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $bill->due_at->format('M d, Y') }}</td>
                    <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">₱{{ number_format((float) $balance, 2) }}</td>
                    <td class="px-4 py-3"><flux:badge :color="$statusColor">{{ $status }}</flux:badge></td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap gap-2">
                            <flux:button :href="route('bills.print', $bill)" data-document-preview>View / print bill receipt</flux:button>
                            @can('payments.view')
                                @if ($bill->status !== 'void' && bccomp($balance, '0', 2) > 0)
                                    <flux:button :href="route('portal.section', ['section' => 'payments', 'bill' => $bill->id])">Submit payment details</flux:button>
                                @endif
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-8 text-center text-zinc-500 dark:text-zinc-400">Your provider has not generated any bills yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $bills->links() }}
</div>
</x-layouts::app>
