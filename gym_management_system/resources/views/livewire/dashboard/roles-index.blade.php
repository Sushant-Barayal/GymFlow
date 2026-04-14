<div class="space-y-5">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>
    @endif

    <div class="flex items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Roles &amp; Permissions</h1>
            <p class="mt-1 text-sm text-slate-400">Create roles and configure permissions for each dashboard module.</p>
        </div>
        <button
            type="button"
            wire:click="{{ $showCreateForm ? 'closeCreateForm' : 'openCreateForm' }}"
            class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500"
        >
            {{ $showCreateForm ? 'Cancel' : 'New Role' }}
        </button>
    </div>

    @if ($showCreateForm)
        <form wire:submit="createRole" class="gf-panel p-4">
            <div class="grid gap-3 md:grid-cols-3">
                <div>
                    <label for="role-name" class="mb-1 block text-sm font-medium text-slate-300">Role Name</label>
                    <input id="role-name" type="text" wire:model="name" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div>
                    <label for="role-slug" class="mb-1 block text-sm font-medium text-slate-300">Role Slug</label>
                    <input id="role-slug" type="text" wire:model="slug" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('slug')" class="mt-1" />
                </div>
                <div>
                    <label for="role-description" class="mb-1 block text-sm font-medium text-slate-300">Description</label>
                    <input id="role-description" type="text" wire:model="description" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('description')" class="mt-1" />
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">Create Role</button>
            </div>
        </form>
    @endif

    <div class="gf-panel overflow-hidden">
        <table class="min-w-full divide-y divide-slate-800 text-sm">
            <thead class="bg-slate-900/60 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Users</th>
                    <th class="px-4 py-3">Permissions</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800 text-slate-200">
                @forelse ($roles as $role)
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-100">{{ $role->name }}</p>
                            <p class="text-xs text-slate-400">{{ $role->slug }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $role->users_count }}</td>
                        <td class="px-4 py-3">{{ $role->permissions_count }}</td>
                        <td class="px-4 py-3">{{ $role->is_system ? 'System' : 'Custom' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('dashboard.roles.edit', ['role' => $role->id]) }}" wire:navigate class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-200 hover:bg-slate-800">Edit Permissions</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-slate-400">No roles found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
