<div class="space-y-5">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>
    @endif

    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Edit Role Access</h1>
            <p class="mt-1 text-sm text-slate-400">Configure permission matrix for {{ $role->name }}.</p>
        </div>
        <a href="{{ route('dashboard.roles.index') }}" wire:navigate class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:bg-slate-800">Back to Roles</a>
    </div>

    <form wire:submit="saveRoleDetails" class="gf-panel p-4">
        <div class="grid gap-3 md:grid-cols-2">
            <div>
                <label for="edit-role-name" class="mb-1 block text-sm font-medium text-slate-300">Role Name</label>
                <input id="edit-role-name" type="text" wire:model="name" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>
            <div>
                <label for="edit-role-description" class="mb-1 block text-sm font-medium text-slate-300">Description</label>
                <input id="edit-role-description" type="text" wire:model="description" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                <x-input-error :messages="$errors->get('description')" class="mt-1" />
            </div>
        </div>
        <div class="mt-4">
            <button type="submit" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">Save Role Details</button>
        </div>
    </form>

    <div class="space-y-4">
        @foreach ($modules as $module)
            @php($modulePermissionCount = collect($module['actions'])->count())
            @php($selectedCount = collect($module['actions'])->filter(fn ($action) => in_array($module['key'].'.'.$action['key'], $selectedPermissions, true))->count())
            <section class="gf-panel overflow-hidden">
                <div class="border-b border-slate-800 px-4 py-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-lg font-semibold text-slate-100">{{ $module['label'] }}</h2>
                        <div class="flex items-center gap-2 text-xs text-slate-400">
                            <span>{{ $selectedCount }} / {{ $modulePermissionCount }} selected</span>
                            <button type="button" wire:click="selectModule('{{ $module['key'] }}')" class="rounded-md border border-slate-700 px-2 py-1 text-slate-300 hover:bg-slate-800">Select all</button>
                            <button type="button" wire:click="clearModule('{{ $module['key'] }}')" class="rounded-md border border-slate-700 px-2 py-1 text-amber-300 hover:bg-slate-800">Deselect all</button>
                        </div>
                    </div>
                </div>
                <div class="grid gap-2 p-4 sm:grid-cols-2 lg:grid-cols-5">
                    @foreach ($module['actions'] as $action)
                        @php($permissionKey = $module['key'].'.'.$action['key'])
                        <label class="flex items-center gap-2 rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-200">
                            <input type="checkbox" wire:model="selectedPermissions" value="{{ $permissionKey }}" class="rounded border-slate-600 bg-slate-800 text-cyan-500 focus:ring-cyan-500">
                            <span>{{ $action['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <div>
        <button type="button" wire:click="savePermissions" class="rounded-xl bg-cyan-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-cyan-500">Save Permissions</button>
        <x-input-error :messages="$errors->get('selectedPermissions.*')" class="mt-2" />
    </div>
</div>
