<div class="space-y-5" wire:poll.10s>
    @if (session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>
    @endif

    <div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">RFID Attendance</h1>
        <p class="mt-1 text-sm text-slate-400">Monitor real-time RFID scans, access decisions, and member check-ins.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Today Scans</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $todayScans }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Granted</p><p class="mt-2 text-3xl font-bold text-emerald-300">{{ $todayGranted }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Denied</p><p class="mt-2 text-3xl font-bold text-rose-300">{{ $todayDenied }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Unknown Tag Denied</p><p class="mt-2 text-3xl font-bold text-amber-300">{{ $unknownTagDenials }}</p></div>
    </div>

    <div class="gf-panel p-4">
        <div class="grid gap-3 md:grid-cols-4">
            <div class="md:col-span-2">
                <label for="rfid-search" class="mb-1 block text-sm font-medium text-slate-300">Search</label>
                <input id="rfid-search" wire:model.live.debounce.300ms="search" type="text" placeholder="Search by tag, member, email, or device" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
            </div>
            <div>
                <label for="rfid-status" class="mb-1 block text-sm font-medium text-slate-300">Status</label>
                <select id="rfid-status" wire:model.live="statusFilter" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <option>All</option>
                    <option>Granted</option>
                    <option>Denied</option>
                </select>
            </div>
            <div>
                <label for="rfid-date" class="mb-1 block text-sm font-medium text-slate-300">Date</label>
                <div class="flex gap-2">
                    <input id="rfid-date" wire:model.live="dateFilter" type="date" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <button wire:click="clearDateFilter" type="button" class="rounded-lg border border-slate-700 px-3 text-sm text-slate-300 hover:bg-slate-800">Clear</button>
                </div>
            </div>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-3 py-2">Scanned At</th>
                        <th class="px-3 py-2">RFID Tag</th>
                        <th class="px-3 py-2">Member</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Reason</th>
                        <th class="px-3 py-2">Device</th>
                        <th class="px-3 py-2">Source IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse ($logs as $log)
                        <tr class="text-slate-200">
                            <td class="px-3 py-3 text-slate-400">{{ $log->scanned_at?->format('M d, Y h:i:s A') ?? '-' }}</td>
                            <td class="px-3 py-3 font-mono text-xs">{{ $log->rfid_tag }}</td>
                            <td class="px-3 py-3">{{ $log->member?->name ?? 'Unknown member' }}</td>
                            <td class="px-3 py-3"><x-status-badge :value="$log->access_status" /></td>
                            <td class="px-3 py-3 text-slate-400">{{ $log->denial_reason ?? '-' }}</td>
                            <td class="px-3 py-3 text-slate-300">{{ $log->device_id ?? '-' }}</td>
                            <td class="px-3 py-3 text-slate-400">{{ $log->source_ip ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-10 text-center text-slate-400">No RFID attendance logs found for the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $logs->links() }}</div>
    </div>
</div>
