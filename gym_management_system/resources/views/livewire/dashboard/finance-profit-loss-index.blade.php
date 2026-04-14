<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Profit &amp; Loss</h1>
            <p class="mt-1 text-sm text-slate-400">Income and expense performance across recent periods.</p>
        </div>
        <div class="w-full max-w-[220px]">
            <label for="pl-range" class="mb-1 block text-sm font-medium text-slate-300">Range</label>
            <select id="pl-range" wire:model.live="range" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                @foreach ($rangeOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Income</p><p class="mt-2 text-3xl font-bold text-emerald-300">$ {{ number_format($income, 2) }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Expenses</p><p class="mt-2 text-3xl font-bold text-rose-300">$ {{ number_format($expenses, 2) }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Net Profit</p><p class="mt-2 text-3xl font-bold {{ $netProfit >= 0 ? 'text-cyan-300' : 'text-rose-300' }}">$ {{ number_format($netProfit, 2) }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Profit Margin</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $profitMargin }}%</p><p class="mt-1 text-xs text-slate-400">{{ $expenseTransactionCount }} expense transaction(s)</p></div>
    </div>

    @if (! $hasExpenseData)
        <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
            No expense transactions with category/type metadata were found in this range, so expenses are currently shown as zero.
        </div>
    @endif

    <div class="gf-panel p-4">
        <h2 class="gf-title">Monthly Breakdown</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-3 py-2">Month</th>
                        <th class="px-3 py-2">Income</th>
                        <th class="px-3 py-2">Expense</th>
                        <th class="px-3 py-2">Net</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @foreach ($monthlyBreakdown as $row)
                        <tr class="text-slate-200">
                            <td class="px-3 py-3 font-semibold">{{ $row['label'] }}</td>
                            <td class="px-3 py-3 text-emerald-300">$ {{ number_format($row['income'], 2) }}</td>
                            <td class="px-3 py-3 text-rose-300">$ {{ number_format($row['expense'], 2) }}</td>
                            <td class="px-3 py-3 {{ $row['net'] >= 0 ? 'text-cyan-300' : 'text-rose-300' }}">$ {{ number_format($row['net'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
