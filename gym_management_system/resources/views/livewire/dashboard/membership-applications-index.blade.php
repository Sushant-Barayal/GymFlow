<div class="space-y-5">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">{{ session('error') }}</div>
    @endif

    <div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Membership Applications</h1>
        <p class="mt-1 text-sm text-slate-400">Review and process incoming membership requests.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Total</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $totalApplications }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Pending</p><p class="mt-2 text-3xl font-bold text-yellow-300">{{ $pendingApplications }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Approved</p><p class="mt-2 text-3xl font-bold text-emerald-300">{{ $approvedApplications }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Rejected</p><p class="mt-2 text-3xl font-bold text-rose-300">{{ $rejectedApplications }}</p></div>
    </div>

    <div class="gf-panel p-4">
        <div class="grid gap-3 md:grid-cols-3">
            <div>
                <label for="application-search" class="mb-1 block text-sm font-medium text-slate-300">Search</label>
                <input id="application-search" wire:model.live.debounce.300ms="search" type="text" placeholder="Search by name or phone" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
            </div>
            <div>
                <label for="application-status" class="mb-1 block text-sm font-medium text-slate-300">Status</label>
                <select id="application-status" wire:model.live="statusFilter" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <option>All</option>
                    <option>Pending</option>
                    <option>Approved</option>
                    <option>Rejected</option>
                </select>
            </div>
            <div>
                <label for="application-plan" class="mb-1 block text-sm font-medium text-slate-300">Plan</label>
                <select id="application-plan" wire:model.live="planFilter" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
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
                        <th class="px-3 py-2">Applicant</th>
                        <th class="px-3 py-2">Phone</th>
                        <th class="px-3 py-2">Plan</th>
                        <th class="px-3 py-2">Date</th>
                        <th class="px-3 py-2">Note</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse ($applications as $application)
                        <tr class="text-slate-200">
                            <td class="px-3 py-3">
                                <p class="font-semibold">{{ $application->name }}</p>
                                <p class="text-xs text-slate-400">{{ $application->email }}</p>
                            </td>
                            <td class="px-3 py-3">{{ $application->phone }}</td>
                            <td class="px-3 py-3">{{ $application->plan }}</td>
                            <td class="px-3 py-3 text-slate-400">{{ $application->applied_at?->format('M d, Y') }}</td>
                            <td class="px-3 py-3 text-slate-400">{{ $application->note ?: 'No note' }}</td>
                            <td class="px-3 py-3"><x-status-badge :value="$application->status" /></td>
                            <td class="px-3 py-3">
                                @if ($application->status === 'Pending')
                                    <div class="flex gap-2">
                                        <button wire:click="approve({{ $application->id }})" class="rounded-lg bg-emerald-600 px-2 py-1 text-xs font-semibold text-white hover:bg-emerald-500">Approve</button>
                                        <button wire:click="reject({{ $application->id }})" class="rounded-lg bg-rose-600 px-2 py-1 text-xs font-semibold text-white hover:bg-rose-500">Reject</button>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-500">No action available</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-10 text-center text-slate-400">No applications match the selected filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $applications->links() }}</div>
    </div>
</div>
