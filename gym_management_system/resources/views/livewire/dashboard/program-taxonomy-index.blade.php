<div class="space-y-5">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Program Levels &amp; Tags</h1>
            <p class="mt-1 text-sm text-slate-400">Create and manage selectable levels and tags for Programs.</p>
        </div>
        <a href="{{ route('dashboard.programs') }}" wire:navigate class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:bg-slate-800">Back to Programs</a>
    </div>

    <div class="grid gap-5 xl:grid-cols-2">
        <div class="gf-panel p-4 space-y-4">
            <h2 class="gf-title">Levels</h2>
            <form wire:submit="saveLevel" class="grid gap-3 md:grid-cols-2">
                <div>
                    <label for="level-name" class="mb-1 block text-sm font-medium text-slate-300">Name</label>
                    <input id="level-name" wire:model="level_name" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('level_name')" class="mt-1" />
                </div>
                <div>
                    <label for="level-slug" class="mb-1 block text-sm font-medium text-slate-300">Slug</label>
                    <input id="level-slug" wire:model="level_slug" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('level_slug')" class="mt-1" />
                </div>
                <div class="md:col-span-2">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-200">
                        <input type="checkbox" wire:model="level_is_active" class="rounded border-slate-600 bg-slate-900 text-cyan-500 focus:ring-cyan-500">
                        Active Level
                    </label>
                    <x-input-error :messages="$errors->get('level_is_active')" class="mt-1" />
                </div>
                <div class="md:col-span-2 flex gap-2">
                    <button type="submit" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">{{ $editingLevelId ? 'Update Level' : 'Save Level' }}</button>
                    @if ($editingLevelId)
                        <button type="button" wire:click="cancelLevelEdit" class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:bg-slate-800">Cancel</button>
                    @endif
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="text-xs uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-3 py-2">Level</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @forelse ($levels as $level)
                            <tr class="text-slate-200">
                                <td class="px-3 py-3">
                                    <p class="font-semibold">{{ $level->name }}</p>
                                    <p class="text-xs text-slate-400">{{ $level->slug }}</p>
                                </td>
                                <td class="px-3 py-3"><x-status-badge :value="$level->is_active ? 'Active' : 'Inactive'" /></td>
                                <td class="px-3 py-3">
                                    <div class="flex justify-end gap-2">
                                        <button wire:click="editLevel({{ $level->id }})" class="rounded-lg border border-slate-700 px-2.5 py-1.5 text-xs font-semibold text-slate-200 hover:bg-slate-800">Edit</button>
                                        <button wire:click="deleteLevel({{ $level->id }})" wire:confirm="Delete this level?" class="rounded-lg border border-rose-600/40 px-2.5 py-1.5 text-xs font-semibold text-rose-300 hover:bg-rose-900/30">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-3 py-6 text-center text-slate-400">No levels added yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="gf-panel p-4 space-y-4">
            <h2 class="gf-title">Tags</h2>
            <form wire:submit="saveTag" class="grid gap-3 md:grid-cols-2">
                <div>
                    <label for="tag-name" class="mb-1 block text-sm font-medium text-slate-300">Name</label>
                    <input id="tag-name" wire:model="tag_name" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('tag_name')" class="mt-1" />
                </div>
                <div>
                    <label for="tag-slug" class="mb-1 block text-sm font-medium text-slate-300">Slug</label>
                    <input id="tag-slug" wire:model="tag_slug" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('tag_slug')" class="mt-1" />
                </div>
                <div class="md:col-span-2">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-200">
                        <input type="checkbox" wire:model="tag_is_active" class="rounded border-slate-600 bg-slate-900 text-cyan-500 focus:ring-cyan-500">
                        Active Tag
                    </label>
                    <x-input-error :messages="$errors->get('tag_is_active')" class="mt-1" />
                </div>
                <div class="md:col-span-2 flex gap-2">
                    <button type="submit" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">{{ $editingTagId ? 'Update Tag' : 'Save Tag' }}</button>
                    @if ($editingTagId)
                        <button type="button" wire:click="cancelTagEdit" class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:bg-slate-800">Cancel</button>
                    @endif
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="text-xs uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-3 py-2">Tag</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @forelse ($tags as $tag)
                            <tr class="text-slate-200">
                                <td class="px-3 py-3">
                                    <p class="font-semibold">{{ $tag->name }}</p>
                                    <p class="text-xs text-slate-400">{{ $tag->slug }}</p>
                                </td>
                                <td class="px-3 py-3"><x-status-badge :value="$tag->is_active ? 'Active' : 'Inactive'" /></td>
                                <td class="px-3 py-3">
                                    <div class="flex justify-end gap-2">
                                        <button wire:click="editTag({{ $tag->id }})" class="rounded-lg border border-slate-700 px-2.5 py-1.5 text-xs font-semibold text-slate-200 hover:bg-slate-800">Edit</button>
                                        <button wire:click="deleteTag({{ $tag->id }})" wire:confirm="Delete this tag?" class="rounded-lg border border-rose-600/40 px-2.5 py-1.5 text-xs font-semibold text-rose-300 hover:bg-rose-900/30">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-3 py-6 text-center text-slate-400">No tags added yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
