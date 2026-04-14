<div class="space-y-5">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">{{ session('error') }}</div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Transactions</h1>
            <p class="mt-1 text-sm text-slate-400">Track and manage payment transactions.</p>
        </div>
        <button wire:click="{{ $showCreateForm ? 'closeCreateForm' : 'openCreateForm' }}" class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-white">{{ $showCreateForm ? 'Close Form' : 'Add Transaction' }}</button>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Total Amount</p><p class="mt-2 text-3xl font-bold text-slate-50">$ {{ number_format($totalAmount, 2) }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Paid Amount</p><p class="mt-2 text-3xl font-bold text-emerald-300">$ {{ number_format($paidAmount, 2) }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Pending Amount</p><p class="mt-2 text-3xl font-bold text-amber-300">$ {{ number_format($pendingAmount, 2) }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Overdue Invoices</p><p class="mt-2 text-3xl font-bold text-rose-300">{{ $overdueCount }}</p></div>
    </div>

    @if ($showCreateForm)
        <div class="gf-panel p-4">
            <h2 class="gf-title mb-3">Record Transaction</h2>
            <form wire:submit="createTransaction" class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div class="xl:col-span-2">
                    <label for="tx-user" class="mb-1 block text-sm font-medium text-slate-300">Member</label>
                    <select id="tx-user" wire:model="user_id" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                        <option value="">Select member</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('user_id')" class="mt-1" />
                </div>
                <div>
                    <label for="tx-reference" class="mb-1 block text-sm font-medium text-slate-300">Reference</label>
                    <input id="tx-reference" wire:model="reference" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('reference')" class="mt-1" />
                </div>
                <div>
                    <label for="tx-amount" class="mb-1 block text-sm font-medium text-slate-300">Amount</label>
                    <input id="tx-amount" wire:model="amount" type="number" step="0.01" min="0.01" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                </div>
                <div>
                    <label for="tx-currency" class="mb-1 block text-sm font-medium text-slate-300">Currency</label>
                    <input id="tx-currency" wire:model="currency" type="text" maxlength="3" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 uppercase text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('currency')" class="mt-1" />
                </div>
                <div>
                    <label for="tx-status" class="mb-1 block text-sm font-medium text-slate-300">Status</label>
                    <select id="tx-status" wire:model="status" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                        <option value="pending">pending</option>
                        <option value="paid">paid</option>
                        <option value="failed">failed</option>
                    </select>
                    <x-input-error :messages="$errors->get('status')" class="mt-1" />
                </div>
                <div>
                    <label for="tx-due-date" class="mb-1 block text-sm font-medium text-slate-300">Due Date</label>
                    <input id="tx-due-date" wire:model="due_date" type="date" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('due_date')" class="mt-1" />
                </div>
                <div>
                    <label for="tx-paid-at" class="mb-1 block text-sm font-medium text-slate-300">Paid At (optional)</label>
                    <input id="tx-paid-at" wire:model="paid_at" type="datetime-local" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('paid_at')" class="mt-1" />
                </div>
                <div class="md:col-span-2 xl:col-span-4">
                    <label for="tx-description" class="mb-1 block text-sm font-medium text-slate-300">Description</label>
                    <textarea id="tx-description" wire:model="description" rows="2" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100"></textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-1" />
                </div>
                <div class="md:col-span-2 xl:col-span-4">
                    <button type="submit" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">Save Transaction</button>
                </div>
            </form>
        </div>
    @endif

    <div class="gf-panel p-4">
        <div class="grid gap-3 md:grid-cols-2">
            <div>
                <label for="transaction-search" class="mb-1 block text-sm font-medium text-slate-300">Search</label>
                <input id="transaction-search" wire:model.live.debounce.300ms="search" type="text" placeholder="Reference, member name, or email" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
            </div>
            <div>
                <label for="transaction-status-filter" class="mb-1 block text-sm font-medium text-slate-300">Status</label>
                <select id="transaction-status-filter" wire:model.live="statusFilter" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <option>All</option>
                    <option>Paid</option>
                    <option>Pending</option>
                    <option>Failed</option>
                </select>
            </div>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-3 py-2">Reference</th>
                        <th class="px-3 py-2">Member</th>
                        <th class="px-3 py-2">Amount</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Due Date</th>
                        <th class="px-3 py-2">Paid At</th>
                        <th class="px-3 py-2">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse ($transactions as $transaction)
                        @php($meta = is_array($transaction->meta) ? $transaction->meta : [])
                        @php($provider = strtolower((string) ($meta['provider'] ?? 'manual')))
                        @php($esewaMeta = is_array($meta['esewa'] ?? null) ? $meta['esewa'] : [])
                        @php($khaltiMeta = is_array($meta['khalti'] ?? null) ? $meta['khalti'] : [])
                        @php($timeline = $provider === 'khalti' ? (is_array($khaltiMeta['timeline'] ?? null) ? $khaltiMeta['timeline'] : []) : (is_array($esewaMeta['timeline'] ?? null) ? $esewaMeta['timeline'] : []))
                        <tr class="text-slate-200">
                            <td class="px-3 py-3 font-semibold">{{ $transaction->reference }}</td>
                            <td class="px-3 py-3">{{ $transaction->user?->name ?? '-' }}</td>
                            <td class="px-3 py-3">{{ strtoupper((string) $transaction->currency) }} {{ number_format((float) $transaction->amount, 2) }}</td>
                            <td class="px-3 py-3"><x-status-badge :value="$transaction->status" /></td>
                            <td class="px-3 py-3 text-slate-400">{{ $transaction->due_date?->format('M d, Y') ?? '-' }}</td>
                            <td class="px-3 py-3 text-slate-400">{{ $transaction->paid_at?->format('M d, Y h:i A') ?? '-' }}</td>
                            <td class="px-3 py-3">
                                <div class="flex flex-wrap gap-2">
                                    @if ($transaction->status !== 'paid')
                                        <button wire:click="markPaid({{ $transaction->id }})" class="rounded-lg border border-emerald-600/40 bg-emerald-600/20 px-2 py-1 text-xs text-emerald-200 hover:bg-emerald-600/30">Mark Paid</button>
                                    @endif
                                    @if ($transaction->status !== 'pending')
                                        <button wire:click="markPending({{ $transaction->id }})" class="rounded-lg border border-amber-600/40 bg-amber-600/20 px-2 py-1 text-xs text-amber-200 hover:bg-amber-600/30">Mark Pending</button>
                                    @endif
                                    @if ($provider === 'esewa')
                                        <button wire:click="retryEsewaVerification({{ $transaction->id }})" class="rounded-lg border border-cyan-600/40 bg-cyan-600/20 px-2 py-1 text-xs text-cyan-200 hover:bg-cyan-600/30">Retry Verify</button>
                                    @endif
                                    @if ($provider === 'khalti')
                                        <button wire:click="retryKhaltiVerification({{ $transaction->id }})" class="rounded-lg border border-cyan-600/40 bg-cyan-600/20 px-2 py-1 text-xs text-cyan-200 hover:bg-cyan-600/30">Retry Verify</button>
                                    @endif
                                    <button wire:click="deleteTransaction({{ $transaction->id }})" wire:confirm="Delete this transaction?" class="rounded-lg border border-rose-600/40 bg-rose-600/20 px-2 py-1 text-xs text-rose-200 hover:bg-rose-600/30">Delete</button>
                                </div>
                            </td>
                        </tr>

                        <tr class="bg-slate-950/20 text-xs text-slate-300">
                            <td colspan="7" class="px-3 pb-3 pt-0">
                                <div class="rounded-xl border border-slate-800/80 bg-slate-950/30 px-3 py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-md border border-slate-700 bg-slate-900 px-2 py-1 text-[11px] uppercase tracking-wide text-slate-300">Provider: {{ strtoupper($provider) }}</span>
                                        @if ($provider === 'esewa')
                                            <span class="rounded-md border border-slate-700 bg-slate-900 px-2 py-1 text-[11px] text-slate-300">Gateway Status: {{ $esewaMeta['status'] ?? '-' }}</span>
                                            <span class="rounded-md border border-slate-700 bg-slate-900 px-2 py-1 text-[11px] text-slate-300">Ref ID: {{ $esewaMeta['ref_id'] ?? '-' }}</span>
                                            <span class="rounded-md border border-slate-700 bg-slate-900 px-2 py-1 text-[11px] text-slate-300">Verified At: {{ $esewaMeta['verified_at'] ?? '-' }}</span>
                                        @endif
                                        @if ($provider === 'khalti')
                                            <span class="rounded-md border border-slate-700 bg-slate-900 px-2 py-1 text-[11px] text-slate-300">Gateway Status: {{ $khaltiMeta['status'] ?? '-' }}</span>
                                            <span class="rounded-md border border-slate-700 bg-slate-900 px-2 py-1 text-[11px] text-slate-300">PIDX: {{ $khaltiMeta['pidx'] ?? '-' }}</span>
                                            <span class="rounded-md border border-slate-700 bg-slate-900 px-2 py-1 text-[11px] text-slate-300">Verified At: {{ $khaltiMeta['verified_at'] ?? '-' }}</span>
                                        @endif
                                    </div>

                                    @if ($provider === 'esewa' || $provider === 'khalti')
                                        <div class="mt-3 grid gap-3 lg:grid-cols-2">
                                            <details class="rounded-lg border border-slate-800 bg-slate-900/50 p-2" open>
                                                <summary class="cursor-pointer font-semibold text-slate-200">Verification Timeline ({{ count($timeline) }})</summary>
                                                <div class="mt-2">
                                                    @if (count($timeline) === 0)
                                                        <p class="text-slate-500">No timeline events recorded yet.</p>
                                                    @else
                                                        <ul class="space-y-2">
                                                            @foreach ($timeline as $event)
                                                                <li class="rounded-md border border-slate-800 bg-slate-950/40 px-2 py-2">
                                                                    <p class="font-semibold text-slate-200">{{ strtoupper((string) ($event['event'] ?? 'event')) }} <span class="font-normal text-slate-400">({{ $event['source'] ?? 'system' }})</span></p>
                                                                    <p class="text-slate-400">Status: {{ $event['status'] ?? '-' }} | At: {{ $event['at'] ?? '-' }}</p>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                </div>
                                            </details>

                                            <details class="rounded-lg border border-slate-800 bg-slate-900/50 p-2">
                                                <summary class="cursor-pointer font-semibold text-slate-200">Callback Payload</summary>
                                                <pre class="mt-2 max-h-64 overflow-auto rounded-md border border-slate-800 bg-slate-950/50 p-2 text-[11px] leading-5 text-slate-300">{{ json_encode($provider === 'khalti' ? ($khaltiMeta['callback_payload'] ?? []) : ($esewaMeta['callback_payload'] ?? []), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                            </details>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-10 text-center text-slate-400">No transactions found for the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $transactions->links() }}</div>
    </div>
</div>
