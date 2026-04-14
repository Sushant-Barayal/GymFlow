<div class="space-y-5">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">{{ session('error') }}</div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Class Scheduling</h1>
            <p class="mt-1 text-sm text-slate-400">Add, update, and manage class schedules for members.</p>
        </div>

        @if (auth()->user()?->hasPermission('programs.create'))
            <button wire:click="openCreateForm" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">Add Session</button>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Total Sessions</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $totalSessions }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Scheduled</p><p class="mt-2 text-3xl font-bold text-cyan-300">{{ $scheduledSessions }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Active</p><p class="mt-2 text-3xl font-bold text-emerald-300">{{ $activeSessions }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Cancelled</p><p class="mt-2 text-3xl font-bold text-rose-300">{{ $cancelledSessions }}</p></div>
    </div>

    @if ($showCreateForm)
        <div class="gf-panel p-5">
            <h2 class="text-xl font-bold text-slate-100">{{ $editingSessionId ? 'Edit Class Session' : 'Create Class Session' }}</h2>

            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-300">Program</label>
                    <select wire:model="program_id" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                        <option value="">Select Program</option>
                        @foreach ($programOptions as $program)
                            <option value="{{ $program->id }}">{{ $program->name }}</option>
                        @endforeach
                    </select>
                    @error('program_id') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-300">Title</label>
                    <input wire:model="title" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100" placeholder="Morning Strength Training">
                    @error('title') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-300">Trainer</label>
                    <input wire:model="trainer" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100" placeholder="Trainer name">
                    @error('trainer') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-300">Capacity</label>
                    <input wire:model="capacity" type="number" min="1" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    @error('capacity') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-300">Starts At</label>
                    <input wire:model="starts_at" type="datetime-local" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    @error('starts_at') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-300">Ends At</label>
                    <input wire:model="ends_at" type="datetime-local" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    @error('ends_at') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-300">Status</label>
                    <select wire:model="status" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                        <option value="scheduled">Scheduled</option>
                        <option value="active">Active</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                    @error('status') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-5 flex flex-wrap gap-2">
                @if ($editingSessionId)
                    <button wire:click="updateClassSession" class="rounded-lg bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">Update Session</button>
                @else
                    <button wire:click="createClassSession" class="rounded-lg bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">Create Session</button>
                @endif
                <button wire:click="closeCreateForm" class="rounded-lg border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:bg-slate-800">Cancel</button>
            </div>
        </div>
    @endif

    <div class="gf-panel p-4">
        <div class="grid gap-3 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-300">Search</label>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search by title, trainer, or program" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-300">Status</label>
                <select wire:model.live="statusFilter" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <option>All</option>
                    <option>Scheduled</option>
                    <option>Active</option>
                    <option>Completed</option>
                    <option>Cancelled</option>
                </select>
            </div>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-3 py-3">Title</th>
                        <th class="px-3 py-3">Program</th>
                        <th class="px-3 py-3">Trainer</th>
                        <th class="px-3 py-3">Starts</th>
                        <th class="px-3 py-3">Capacity</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse ($sessions as $session)
                        <tr class="text-slate-200">
                            <td class="px-3 py-3 font-semibold">{{ $session->title }}</td>
                            <td class="px-3 py-3 text-slate-300">{{ $session->program?->name ?? '-' }}</td>
                            <td class="px-3 py-3 text-slate-300">{{ $session->trainer ?? '-' }}</td>
                            <td class="px-3 py-3 text-slate-400">{{ $session->starts_at?->format('M d, Y h:i A') ?? '-' }}</td>
                            <td class="px-3 py-3 text-slate-300">{{ $session->capacity }}</td>
                            <td class="px-3 py-3"><x-status-badge :value="$session->status" /></td>
                            <td class="px-3 py-3">
                                <div class="flex flex-wrap gap-2">
                                    <button wire:click="editClassSession({{ $session->id }})" class="rounded-lg border border-cyan-600/40 bg-cyan-600/20 px-2 py-1 text-xs text-cyan-200 hover:bg-cyan-600/30">Edit</button>
                                    <button wire:click="deleteClassSession({{ $session->id }})" wire:confirm="Delete this class session?" class="rounded-lg border border-rose-600/40 bg-rose-600/20 px-2 py-1 text-xs text-rose-200 hover:bg-rose-600/30">Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-6 text-center text-sm text-slate-400">No class sessions found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $sessions->links() }}</div>
    </div>
</div>
