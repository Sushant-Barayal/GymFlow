<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Finance Reports</h1>
            <p class="mt-1 text-sm text-slate-400">Monthly summaries, plan distribution, and collections backlog.</p>
        </div>
        <div class="w-full max-w-[220px]">
            <label for="report-window" class="mb-1 block text-sm font-medium text-slate-300">Window</label>
            <select id="report-window" wire:model.live="window" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                @foreach ($windowOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Total Revenue</p><p class="mt-2 text-3xl font-bold text-emerald-300">NPR {{ number_format($totalRevenue, 2) }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Paid Transactions</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $totalTransactions }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Pending Applications</p><p class="mt-2 text-3xl font-bold text-amber-300">{{ $applicationSummary['Pending'] }}</p></div>
    </div>

    <div class="gf-panel p-4">
        <h2 class="gf-title">Monthly Revenue</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-3 py-2">Month</th>
                        <th class="px-3 py-2">Transactions</th>
                        <th class="px-3 py-2">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @foreach ($monthlyRevenue as $row)
                        <tr class="text-slate-200">
                            <td class="px-3 py-3 font-semibold">{{ $row['label'] }}</td>
                            <td class="px-3 py-3">{{ $row['transactions'] }}</td>
                            <td class="px-3 py-3 text-emerald-300">NPR {{ number_format($row['amount'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid gap-4 xl:grid-cols-2">
        <div class="gf-panel p-4">
            <h2 class="gf-title">Pending Receivables by Member</h2>
            <div class="mt-4 space-y-3">
                @forelse ($pendingByUser as $row)
                    <div class="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-950/50 px-3 py-2">
                        <div>
                            <p class="text-sm font-semibold text-slate-100">{{ $row['name'] }}</p>
                            <p class="text-xs text-slate-400">{{ $row['count'] }} invoice(s)</p>
                        </div>
                        <p class="text-sm text-amber-300">NPR {{ number_format($row['amount'], 2) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">No pending receivables.</p>
                @endforelse
            </div>
        </div>

        <div class="space-y-4">
            <div class="gf-panel p-4">
                <h2 class="gf-title">Member Plan Summary</h2>
                <div class="mt-4 space-y-2 text-sm">
                    @forelse ($planSummary as $plan)
                        <div class="flex items-center justify-between">
                            <span class="text-slate-300">{{ $plan->plan }}</span>
                            <span class="font-semibold text-cyan-300">{{ $plan->total }}</span>
                        </div>
                    @empty
                        <p class="text-slate-400">No plans found.</p>
                    @endforelse
                </div>
            </div>

            <div class="gf-panel p-4">
                <h2 class="gf-title">Application Outcomes</h2>
                <div class="mt-4 grid grid-cols-3 gap-2 text-center text-sm">
                    <div class="rounded-xl border border-slate-800 bg-slate-950/50 px-3 py-2"><p class="text-slate-400">Pending</p><p class="mt-1 font-semibold text-amber-300">{{ $applicationSummary['Pending'] }}</p></div>
                    <div class="rounded-xl border border-slate-800 bg-slate-950/50 px-3 py-2"><p class="text-slate-400">Approved</p><p class="mt-1 font-semibold text-emerald-300">{{ $applicationSummary['Approved'] }}</p></div>
                    <div class="rounded-xl border border-slate-800 bg-slate-950/50 px-3 py-2"><p class="text-slate-400">Rejected</p><p class="mt-1 font-semibold text-rose-300">{{ $applicationSummary['Rejected'] }}</p></div>
                </div>
            </div>
        </div>
    </div>
</div>
