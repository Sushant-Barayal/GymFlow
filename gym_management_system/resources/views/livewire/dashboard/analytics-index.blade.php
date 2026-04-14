<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Analytics</h1>
            <p class="mt-1 text-sm text-slate-400">Trends across members, classes, and payment health.</p>
        </div>
        <div class="w-full max-w-[220px]">
            <label for="analytics-range" class="mb-1 block text-sm font-medium text-slate-300">Range</label>
            <select id="analytics-range" wire:model.live="range" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                @foreach ($rangeOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Members Added</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $membersAdded }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Applications</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $applicationsAdded }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Paid Revenue</p><p class="mt-2 text-3xl font-bold text-emerald-300">$ {{ number_format($paidRevenue, 2) }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Sessions Scheduled</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $sessionsScheduled }}</p></div>
    </div>

    <div class="grid gap-4 xl:grid-cols-[2fr_1fr]">
        <div class="gf-panel p-4">
            <h2 class="gf-title">Member Growth</h2>
            <p class="gf-subtitle">Daily registrations for selected range</p>
            <div class="mt-4 space-y-2">
                @forelse ($memberTrend as $trend)
                    <div>
                        <div class="mb-1 flex items-center justify-between text-xs text-slate-400">
                            <span>{{ $trend['day'] }}</span>
                            <span>{{ $trend['total'] }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-slate-800">
                            <div class="h-2 rounded-full bg-cyan-500" style="width: {{ (int) round(($trend['total'] / $memberTrendPeak) * 100) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-sm text-slate-400">No new members found for this range.</p>
                @endforelse
            </div>
        </div>

        <div class="space-y-4">
            <div class="gf-panel p-4">
                <h2 class="gf-title">Applications</h2>
                <div class="mt-3 space-y-2 text-sm">
                    <div class="flex items-center justify-between"><span class="text-slate-300">Pending</span><span class="font-semibold text-amber-300">{{ $applicationStatusCounts['Pending'] }}</span></div>
                    <div class="flex items-center justify-between"><span class="text-slate-300">Approved</span><span class="font-semibold text-emerald-300">{{ $applicationStatusCounts['Approved'] }}</span></div>
                    <div class="flex items-center justify-between"><span class="text-slate-300">Rejected</span><span class="font-semibold text-rose-300">{{ $applicationStatusCounts['Rejected'] }}</span></div>
                </div>
            </div>

            <div class="gf-panel p-4">
                <h2 class="gf-title">Payment Status</h2>
                <div class="mt-3 space-y-2 text-sm">
                    <div class="flex items-center justify-between"><span class="text-slate-300">Paid</span><span class="font-semibold text-emerald-300">{{ $paymentStatusCounts['paid'] }}</span></div>
                    <div class="flex items-center justify-between"><span class="text-slate-300">Pending</span><span class="font-semibold text-amber-300">{{ $paymentStatusCounts['pending'] }}</span></div>
                    <div class="flex items-center justify-between"><span class="text-slate-300">Failed</span><span class="font-semibold text-rose-300">{{ $paymentStatusCounts['failed'] }}</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid gap-4 xl:grid-cols-[2fr_1fr]">
        <div class="gf-panel p-4">
            <h2 class="gf-title">Class Utilization</h2>
            <p class="gf-subtitle">Most recent session occupancy</p>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="text-xs uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-3 py-2">Session</th>
                            <th class="px-3 py-2">Program</th>
                            <th class="px-3 py-2">Starts</th>
                            <th class="px-3 py-2">Booked</th>
                            <th class="px-3 py-2">Occupancy</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @forelse ($classUtilization as $session)
                            <tr class="text-slate-200">
                                <td class="px-3 py-3 font-semibold">{{ $session['title'] }}</td>
                                <td class="px-3 py-3">{{ $session['program'] ?? '-' }}</td>
                                <td class="px-3 py-3">{{ $session['starts_at'] ?? '-' }}</td>
                                <td class="px-3 py-3">{{ $session['booked'] }}/{{ $session['capacity'] }}</td>
                                <td class="px-3 py-3">{{ $session['occupancy'] }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-8 text-center text-slate-400">No sessions to analyze yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="gf-panel p-4">
            <h2 class="gf-title">Top Programs</h2>
            <p class="gf-subtitle">Ranked by session volume</p>
            <div class="mt-4 space-y-3">
                @forelse ($topPrograms as $program)
                    <div class="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-950/50 px-3 py-2">
                        <div>
                            <p class="text-sm font-semibold text-slate-100">{{ $program->name }}</p>
                            <p class="text-xs text-slate-400">{{ $program->is_active ? 'Active' : 'Inactive' }}</p>
                        </div>
                        <span class="text-sm text-cyan-300">{{ $program->class_sessions_count }} sessions</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">No program data available yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
