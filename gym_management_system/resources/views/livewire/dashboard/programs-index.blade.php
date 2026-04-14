<div class="space-y-5">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Programs</h1>
            <p class="mt-1 text-sm text-slate-400">Manage class programs, schedules, and capacity.</p>
        </div>
        <button wire:click="{{ $showCreateForm ? 'closeCreateForm' : 'openCreateForm' }}" class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-white">{{ $showCreateForm ? 'Close Form' : 'Add Program' }}</button>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Total Programs</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $totalPrograms }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Active Programs</p><p class="mt-2 text-3xl font-bold text-emerald-300">{{ $activePrograms }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Inactive Programs</p><p class="mt-2 text-3xl font-bold text-rose-300">{{ $inactivePrograms }}</p></div>
    </div>

    <div class="gf-panel p-4 space-y-4">
        <div>
            <h2 class="gf-title">Program Levels &amp; Tags</h2>
            <p class="mt-1 text-sm text-slate-400">Manage selectable levels and tags without leaving this page.</p>
        </div>

        <div class="grid gap-5 xl:grid-cols-2">
            <div class="space-y-4 rounded-xl border border-slate-800 bg-slate-950/30 p-4">
                <h3 class="text-base font-semibold text-slate-100">Levels</h3>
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

            <div class="space-y-4 rounded-xl border border-slate-800 bg-slate-950/30 p-4">
                <h3 class="text-base font-semibold text-slate-100">Tags</h3>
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

    @if ($showCreateForm)
        <div class="gf-panel p-4">
            <h2 class="gf-title mb-3">{{ $editingProgramId ? 'Edit Program' : 'Add New Program' }}</h2>
            <form wire:submit="{{ $editingProgramId ? 'updateProgram' : 'createProgram' }}" class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label for="program-name" class="mb-1 block text-sm font-medium text-slate-300">Name</label>
                    <input id="program-name" wire:model="name" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div>
                    <label for="program-slug" class="mb-1 block text-sm font-medium text-slate-300">Slug</label>
                    <input id="program-slug" wire:model="slug" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('slug')" class="mt-1" />
                </div>
                <div>
                    <label for="program-level" class="mb-1 block text-sm font-medium text-slate-300">Level</label>
                    <select id="program-level" wire:model="level_id" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                        <option value="">Select Level</option>
                        @foreach ($levelOptions as $level)
                            <option value="{{ $level->id }}">{{ $level->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('level_id')" class="mt-1" />
                </div>
                <div>
                    <label for="program-trainer" class="mb-1 block text-sm font-medium text-slate-300">Trainer</label>
                    <select id="program-trainer" wire:model="trainer_staff_id" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                        <option value="">Select Trainer</option>
                        @foreach ($trainerOptions as $trainer)
                            <option value="{{ $trainer->id }}">{{ $trainer->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('trainer_staff_id')" class="mt-1" />
                </div>
                <div class="md:col-span-2" x-data="{ open: false }" @click.outside="open = false">
                    <label class="mb-1 block text-sm font-medium text-slate-300">Tags</label>
                    <button type="button" @click="open = !open" class="flex w-full items-center justify-between rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                        <span>
                            @if (count($tag_ids) > 0)
                                {{ $tagOptions->whereIn('id', $tag_ids)->pluck('name')->implode(', ') }}
                            @else
                                Select Tags
                            @endif
                        </span>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="open" x-transition class="mt-2 max-h-56 overflow-auto rounded-lg border border-slate-700 bg-slate-900 p-2 shadow-xl">
                        @foreach ($tagOptions as $tag)
                            <label class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm text-slate-200 hover:bg-slate-800">
                                <input type="checkbox" wire:model="tag_ids" value="{{ $tag->id }}" class="rounded border-slate-600 bg-slate-900 text-cyan-500 focus:ring-cyan-500">
                                <span>{{ $tag->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('tag_ids')" class="mt-1" />
                    <x-input-error :messages="$errors->get('tag_ids.*')" class="mt-1" />
                </div>
                <div>
                    <label for="program-duration" class="mb-1 block text-sm font-medium text-slate-300">Duration</label>
                    <input id="program-duration" wire:model="duration_time" type="text" inputmode="numeric" placeholder="60 mins" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('duration_time')" class="mt-1" />
                </div>
                <div>
                    <label for="program-capacity" class="mb-1 block text-sm font-medium text-slate-300">Capacity</label>
                    <input id="program-capacity" wire:model="capacity" type="number" min="1" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('capacity')" class="mt-1" />
                </div>
                <div class="md:col-span-2 xl:col-span-4">
                    <label class="mb-1 block text-sm font-medium text-slate-300">Schedule Days</label>
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($dayOptions as $day)
                            <label class="inline-flex items-center gap-2 rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-200">
                                <input type="checkbox" value="{{ $day }}" wire:model="schedule_days" class="rounded border-slate-600 bg-slate-900 text-cyan-500 focus:ring-cyan-500">
                                {{ $day }}
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('schedule_days')" class="mt-1" />
                    <x-input-error :messages="$errors->get('schedule_days.*')" class="mt-1" />
                </div>
                <div class="md:col-span-2">
                    <label for="program-description" class="mb-1 block text-sm font-medium text-slate-300">Description</label>
                    <textarea id="program-description" wire:model="description" rows="3" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100"></textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-1" />
                </div>
                <div class="flex items-end">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-200">
                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-600 bg-slate-900 text-cyan-500 focus:ring-cyan-500">
                        Active Program
                    </label>
                    <x-input-error :messages="$errors->get('is_active')" class="mt-1" />
                </div>
                <div class="md:col-span-2 xl:col-span-4 flex flex-wrap gap-2">
                    <button type="submit" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">{{ $editingProgramId ? 'Update Program' : 'Save Program' }}</button>
                    @if ($editingProgramId)
                        <button type="button" wire:click="closeCreateForm" class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:bg-slate-800">Cancel</button>
                    @endif
                </div>
            </form>
        </div>
    @endif

    <div class="gf-panel p-4">
        <div class="grid gap-3 md:grid-cols-2">
            <div>
                <label for="program-search" class="mb-1 block text-sm font-medium text-slate-300">Search</label>
                <input id="program-search" wire:model.live.debounce.300ms="search" type="text" placeholder="Search by name, slug, trainer" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
            </div>
            <div>
                <label for="program-status-filter" class="mb-1 block text-sm font-medium text-slate-300">Status</label>
                <select id="program-status-filter" wire:model.live="statusFilter" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <option>All</option>
                    <option>Active</option>
                    <option>Inactive</option>
                </select>
            </div>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-3 py-2">Name</th>
                        <th class="px-3 py-2">Level</th>
                        <th class="px-3 py-2">Tags</th>
                        <th class="px-3 py-2">Trainer</th>
                        <th class="px-3 py-2">Schedule</th>
                        <th class="px-3 py-2">Duration</th>
                        <th class="px-3 py-2">Capacity</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse ($programs as $program)
                        <tr class="text-slate-200">
                            <td class="px-3 py-3">
                                <p class="font-semibold">{{ $program->name }}</p>
                                <p class="text-xs text-slate-400">{{ $program->slug }}</p>
                            </td>
                            <td class="px-3 py-3">{{ $program->level?->name ?: 'N/A' }}</td>
                            <td class="px-3 py-3">{{ $program->tags->pluck('name')->implode(', ') ?: 'N/A' }}</td>
                            <td class="px-3 py-3">{{ $program->trainer ?: 'N/A' }}</td>
                            <td class="px-3 py-3">{{ $program->schedule ?: 'N/A' }}</td>
                            <td class="px-3 py-3">{{ $program->duration ?: 'N/A' }}</td>
                            <td class="px-3 py-3">{{ $program->capacity }}</td>
                            <td class="px-3 py-3"><x-status-badge :value="$program->is_active ? 'Active' : 'Inactive'" /></td>
                            <td class="px-3 py-3">
                                <div class="flex justify-end gap-2">
                                    <button wire:click="editProgram({{ $program->id }})" class="rounded-lg border border-slate-700 px-2.5 py-1.5 text-xs font-semibold text-slate-200 hover:bg-slate-800">Edit</button>
                                    <button wire:click="deleteProgram({{ $program->id }})" wire:confirm="Delete this program?" class="rounded-lg border border-rose-600/40 px-2.5 py-1.5 text-xs font-semibold text-rose-300 hover:bg-rose-900/30">Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-3 py-10 text-center text-slate-400">No programs found for the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $programs->links() }}</div>
    </div>
</div>
