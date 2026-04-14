<div class="space-y-5">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Members</h1>
            <p class="mt-1 text-sm text-slate-400">Manage member records, plans, and statuses.</p>
        </div>
        <button wire:click="$toggle('showCreateForm')" class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-white">{{ $showCreateForm ? 'Close Form' : 'Add Member' }}</button>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Total Members</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $totalMembers }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Active Members</p><p class="mt-2 text-3xl font-bold text-emerald-300">{{ $activeMembers }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Expired Members</p><p class="mt-2 text-3xl font-bold text-rose-300">{{ $expiredMembers }}</p></div>
    </div>

    @if ($showCreateForm)
        <div class="gf-panel p-4">
            <h2 class="gf-title mb-3">Add New Member</h2>
            <form wire:submit="createMember" class="grid gap-3 md:grid-cols-2 xl:grid-cols-5">
                <div>
                    <label for="member-name" class="mb-1 block text-sm font-medium text-slate-300">Name</label>
                    <input id="member-name" wire:model="name" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100 focus:border-cyan-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div>
                    <label for="member-email" class="mb-1 block text-sm font-medium text-slate-300">Email</label>
                    <input id="member-email" wire:model="email" type="email" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100 focus:border-cyan-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('email')" class="mt-1" />
                </div>
                <div>
                    <label for="member-phone" class="mb-1 block text-sm font-medium text-slate-300">Phone</label>
                    <input id="member-phone" wire:model="phone" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100 focus:border-cyan-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                </div>
                <div>
                    <label for="member-plan" class="mb-1 block text-sm font-medium text-slate-300">Plan</label>
                    <select id="member-plan" wire:model="plan" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100 focus:border-cyan-500 focus:outline-none">
                        <option>Basic</option>
                        <option>Standard</option>
                        <option>Premium</option>
                    </select>
                    <x-input-error :messages="$errors->get('plan')" class="mt-1" />
                </div>
                <div>
                    <label for="member-rfid-tag" class="mb-1 block text-sm font-medium text-slate-300">RFID Tag</label>
                    <input id="member-rfid-tag" wire:model="rfid_tag" type="text" placeholder="e.g. 04A3F19B2C" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100 focus:border-cyan-500 focus:outline-none">
                    <x-input-error :messages="$errors->get('rfid_tag')" class="mt-1" />
                </div>
                <div>
                    <label for="member-status" class="mb-1 block text-sm font-medium text-slate-300">Status</label>
                    <select id="member-status" wire:model="status" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100 focus:border-cyan-500 focus:outline-none">
                        <option>Active</option>
                        <option>Expiring</option>
                        <option>Expired</option>
                    </select>
                    <x-input-error :messages="$errors->get('status')" class="mt-1" />
                </div>
                <div class="md:col-span-2 xl:col-span-5">
                    <button type="submit" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500" wire:loading.attr="disabled">Save Member</button>
                </div>
            </form>
        </div>
    @endif

    <div class="gf-panel p-4">
        <div class="grid gap-3 md:grid-cols-3">
            <div>
                <label for="member-search" class="mb-1 block text-sm font-medium text-slate-300">Search</label>
                <input id="member-search" wire:model.live.debounce.300ms="search" type="text" placeholder="Search by name or email" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
            </div>
            <div>
                <label for="status-filter" class="mb-1 block text-sm font-medium text-slate-300">Status</label>
                <select id="status-filter" wire:model.live="statusFilter" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <option>All</option>
                    <option>Active</option>
                    <option>Expiring</option>
                    <option>Expired</option>
                </select>
            </div>
            <div>
                <label for="plan-filter" class="mb-1 block text-sm font-medium text-slate-300">Plan</label>
                <select id="plan-filter" wire:model.live="planFilter" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <option>All</option>
                    <option>Basic</option>
                    <option>Standard</option>
                    <option>Premium</option>
                </select>
            </div>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-3 py-2">Name</th>
                        <th class="px-3 py-2">Email</th>
                        <th class="px-3 py-2">Phone</th>
                        <th class="px-3 py-2">RFID Tag</th>
                        <th class="px-3 py-2">Plan</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Joined</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse ($members as $member)
                        <tr class="text-slate-200">
                            <td class="px-3 py-3 font-semibold">{{ $member->name }}</td>
                            <td class="px-3 py-3">{{ $member->email }}</td>
                            <td class="px-3 py-3">{{ $member->phone }}</td>
                            <td class="px-3 py-3 font-mono text-xs text-slate-300">{{ $member->rfid_tag ?: '-' }}</td>
                            <td class="px-3 py-3">{{ $member->plan }}</td>
                            <td class="px-3 py-3"><x-status-badge :value="$member->status" /></td>
                            <td class="px-3 py-3 text-slate-400">{{ $member->joined_at?->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-10 text-center text-slate-400">No members found for the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $members->links() }}</div>
    </div>
</div>
