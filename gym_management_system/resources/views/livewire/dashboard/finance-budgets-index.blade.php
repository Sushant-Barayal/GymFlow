<div class="space-y-5">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Budgets</h1>
            <p class="mt-1 text-sm text-slate-400">Plan monthly budget targets and compare against tracked spend.</p>
        </div>
        <button wire:click="addBudgetRow" class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-white">Add Budget Row</button>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Total Budget</p><p class="mt-2 text-3xl font-bold text-slate-50">$ {{ number_format($totalBudget, 2) }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Tracked Spend</p><p class="mt-2 text-3xl font-bold text-amber-300">$ {{ number_format($totalSpent, 2) }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Remaining</p><p class="mt-2 text-3xl font-bold {{ $remainingBudget >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">$ {{ number_format($remainingBudget, 2) }}</p></div>
    </div>

    <form wire:submit="saveBudgets" class="gf-panel p-4 space-y-4">
        <div class="max-w-[220px]">
            <label for="budget-month" class="mb-1 block text-sm font-medium text-slate-300">Budget Month</label>
            <input id="budget-month" wire:model="budgetMonth" type="month" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
            <x-input-error :messages="$errors->get('budgetMonth')" class="mt-1" />
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-3 py-2">Category</th>
                        <th class="px-3 py-2">Budgeted</th>
                        <th class="px-3 py-2">Spent</th>
                        <th class="px-3 py-2">Variance</th>
                        <th class="px-3 py-2">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @foreach ($budgets as $index => $budget)
                        @php
                            $row = $categoryRows[$index] ?? ['spent' => 0, 'variance' => (float) ($budget['amount'] ?? 0)];
                        @endphp
                        <tr class="text-slate-200">
                            <td class="px-3 py-3">
                                <input wire:model="budgets.{{ $index }}.category" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100" placeholder="Category name">
                                <x-input-error :messages="$errors->get('budgets.'.$index.'.category')" class="mt-1" />
                            </td>
                            <td class="px-3 py-3">
                                <input wire:model="budgets.{{ $index }}.amount" type="number" min="0" step="0.01" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100" placeholder="0.00">
                                <x-input-error :messages="$errors->get('budgets.'.$index.'.amount')" class="mt-1" />
                            </td>
                            <td class="px-3 py-3 text-amber-300">$ {{ number_format((float) $row['spent'], 2) }}</td>
                            <td class="px-3 py-3 {{ $row['variance'] >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">$ {{ number_format((float) $row['variance'], 2) }}</td>
                            <td class="px-3 py-3">
                                <button type="button" wire:click="removeBudgetRow({{ $index }})" class="rounded-lg border border-rose-600/40 bg-rose-600/20 px-2 py-1 text-xs text-rose-200 hover:bg-rose-600/30">Remove</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>
            <button type="submit" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">Save Budget Plan</button>
        </div>
    </form>
</div>
