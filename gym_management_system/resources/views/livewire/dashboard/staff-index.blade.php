<div class="space-y-5">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Staff</h1>
            <p class="mt-1 text-sm text-slate-400">Manage trainers and operational team members.</p>
        </div>
        <button wire:click="{{ $showCreateForm ? 'closeCreateForm' : 'openCreateForm' }}" class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-white">{{ $showCreateForm ? 'Close Form' : 'Add Staff' }}</button>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Total Staff</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $totalStaff }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Active Staff</p><p class="mt-2 text-3xl font-bold text-emerald-300">{{ $activeStaff }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Inactive Staff</p><p class="mt-2 text-3xl font-bold text-rose-300">{{ $inactiveStaff }}</p></div>
    </div>

    @if ($showCreateForm)
        <div class="gf-panel p-4">
            <h2 class="gf-title mb-3">{{ $editingStaffId ? 'Edit Staff Member' : 'Add Staff Member' }}</h2>
            <form wire:submit="{{ $editingStaffId ? 'updateStaff' : 'createStaff' }}" class="grid gap-3 md:grid-cols-2 xl:grid-cols-5">
                <div>
                    <label for="staff-name" class="mb-1 block text-sm font-medium text-slate-300">Name</label>
                    <input id="staff-name" wire:model="name" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div>
                    <label for="staff-email" class="mb-1 block text-sm font-medium text-slate-300">Email</label>
                    <input id="staff-email" wire:model="email" type="email" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('email')" class="mt-1" />
                </div>
                <div>
                    <label for="staff-phone" class="mb-1 block text-sm font-medium text-slate-300">Phone</label>
                    <input id="staff-phone" wire:model="phone" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                </div>
                <div>
                    <label for="staff-role" class="mb-1 block text-sm font-medium text-slate-300">Role</label>
                    <select id="staff-role" wire:model="role" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                        <option>Admin</option>
                        <option>Manager</option>
                        <option>Trainer</option>
                        <option>Receptionist</option>
                    </select>
                    <x-input-error :messages="$errors->get('role')" class="mt-1" />
                </div>
                <div>
                    <label for="staff-status" class="mb-1 block text-sm font-medium text-slate-300">Status</label>
                    <select id="staff-status" wire:model="status" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                        <option>Active</option>
                        <option>Inactive</option>
                    </select>
                    <x-input-error :messages="$errors->get('status')" class="mt-1" />
                </div>
                <div class="md:col-span-2 xl:col-span-5 flex flex-wrap gap-2">
                    <button type="submit" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">{{ $editingStaffId ? 'Update Staff' : 'Save Staff' }}</button>
                    @if ($editingStaffId)
                        <button type="button" wire:click="closeCreateForm" class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:bg-slate-800">Cancel</button>
                    @endif
                </div>
            </form>
        </div>
    @endif

    <div class="gf-panel p-4">
        <div class="grid gap-3 md:grid-cols-3">
            <div>
                <label for="staff-search" class="mb-1 block text-sm font-medium text-slate-300">Search</label>
                <input id="staff-search" wire:model.live.debounce.300ms="search" type="text" placeholder="Search by name or email" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
            </div>
            <div>
                <label for="staff-status-filter" class="mb-1 block text-sm font-medium text-slate-300">Status</label>
                <select id="staff-status-filter" wire:model.live="statusFilter" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <option>All</option>
                    <option>Active</option>
                    <option>Inactive</option>
                </select>
            </div>
            <div>
                <label for="staff-role-filter" class="mb-1 block text-sm font-medium text-slate-300">Role</label>
                <select id="staff-role-filter" wire:model.live="roleFilter" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <option>All</option>
                    <option>Admin</option>
                    <option>Manager</option>
                    <option>Trainer</option>
                    <option>Receptionist</option>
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
                        <th class="px-3 py-2">Role</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Joined</th>
                        <th class="px-3 py-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse ($staffMembers as $staff)
                        <tr class="text-slate-200">
                            <td class="px-3 py-3 font-semibold">{{ $staff->name }}</td>
                            <td class="px-3 py-3">{{ $staff->email }}</td>
                            <td class="px-3 py-3">{{ $staff->phone }}</td>
                            <td class="px-3 py-3"><x-status-badge :value="$staff->role" /></td>
                            <td class="px-3 py-3"><x-status-badge :value="$staff->status" /></td>
                            <td class="px-3 py-3 text-slate-400">{{ $staff->joined_at?->format('M d, Y') }}</td>
                            <td class="px-3 py-3">
                                <div class="flex justify-end gap-2">
                                    <button wire:click="editStaff({{ $staff->id }})" class="rounded-lg border border-slate-700 px-2.5 py-1.5 text-xs font-semibold text-slate-200 hover:bg-slate-800">Edit</button>
                                    <button wire:click="deleteStaff({{ $staff->id }})" wire:confirm="Delete this staff member?" class="rounded-lg border border-rose-600/40 px-2.5 py-1.5 text-xs font-semibold text-rose-300 hover:bg-rose-900/30">Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-10 text-center text-slate-400">No staff records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $staffMembers->links() }}</div>
    </div>
</div>
