<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Finance Overview</h1>
            <p class="mt-1 text-sm text-slate-400">Collections, receivables, and transaction activity at a glance.</p>
        </div>
        <div class="w-full max-w-[220px]">
            <label for="finance-range" class="mb-1 block text-sm font-medium text-slate-300">Range</label>
            <select id="finance-range" wire:model.live="range" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                @foreach ($rangeOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Collected Revenue</p><p class="mt-2 text-3xl font-bold text-emerald-300">$ {{ number_format($paidRevenue, 2) }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Pending Receivables</p><p class="mt-2 text-3xl font-bold text-amber-300">$ {{ number_format($pendingReceivables, 2) }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Overdue Receivables</p><p class="mt-2 text-3xl font-bold text-rose-300">$ {{ number_format($overdueReceivables, 2) }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Collection Rate</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $collectionRate }}%</p><p class="mt-1 text-xs text-slate-400">{{ $transactionsCount }} transactions in range</p></div>
    </div>

    <div class="grid gap-4 xl:grid-cols-[2fr_1fr]">
        <div class="gf-panel p-4">
            <h2 class="gf-title">Paid Revenue Trend</h2>
            <p class="gf-subtitle">Last 6 months</p>
            <div class="mt-4 space-y-2">
                @foreach ($monthlyTrend as $row)
                    <div>
                        <div class="mb-1 flex items-center justify-between text-xs text-slate-400">
                            <span>{{ $row['label'] }}</span>
                            <span>$ {{ number_format($row['amount'], 2) }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-slate-800">
                            <div class="h-2 rounded-full bg-emerald-500" style="width: {{ (int) round(($row['amount'] / $trendPeak) * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="gf-panel p-4">
            <h2 class="gf-title">Recent Payments</h2>
            <div class="mt-4 space-y-3">
                @forelse ($recentPayments as $payment)
                    <div class="rounded-xl border border-slate-800 bg-slate-950/50 px-3 py-2">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-slate-100">{{ $payment->reference }}</p>
                            <x-status-badge :value="$payment->status" />
                        </div>
                        <p class="mt-1 text-xs text-slate-400">{{ $payment->user?->name ?? 'Unknown user' }}</p>
                        <p class="mt-1 text-sm text-cyan-300">$ {{ number_format((float) $payment->amount, 2) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">No payment records available.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
