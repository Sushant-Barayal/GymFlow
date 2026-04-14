<div class="space-y-5">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">{{ session('error') }}</div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">AI-Powered Retention</h1>
            <p class="mt-1 text-sm text-slate-400">Identify inactive members and send "We Miss You" re-engagement emails.</p>
        </div>
        @if (auth()->user()?->hasPermission('retention.send'))
            <button
                wire:click="sendBulk"
                wire:confirm="Send We Miss You emails to currently filtered members?"
                class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500"
            >
                Send Bulk Reminders
            </button>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Inactive Members</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $summary['total'] }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">High Risk</p><p class="mt-2 text-3xl font-bold text-rose-300">{{ $summary['high_risk'] }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Medium Risk</p><p class="mt-2 text-3xl font-bold text-amber-300">{{ $summary['medium_risk'] }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Low Risk</p><p class="mt-2 text-3xl font-bold text-emerald-300">{{ $summary['low_risk'] }}</p></div>
    </div>

    <div class="gf-panel p-4">
        <div class="grid gap-3 md:grid-cols-4">
            <div>
                <label for="retention-search" class="mb-1 block text-sm font-medium text-slate-300">Search</label>
                <input id="retention-search" wire:model.live.debounce.300ms="search" type="text" placeholder="Name, email, phone, RFID" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
            </div>
            <div>
                <label for="retention-days" class="mb-1 block text-sm font-medium text-slate-300">Min Inactive Days</label>
                <input id="retention-days" wire:model.live="minimumInactiveDays" type="number" min="1" max="365" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
            </div>
            <div>
                <label for="retention-risk" class="mb-1 block text-sm font-medium text-slate-300">Risk</label>
                <select id="retention-risk" wire:model.live="riskFilter" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <option>All</option>
                    <option>High</option>
                    <option>Medium</option>
                    <option>Low</option>
                </select>
            </div>
            <div>
                <label for="retention-cooldown" class="mb-1 block text-sm font-medium text-slate-300">Cooldown (Days)</label>
                <input id="retention-cooldown" wire:model.live="cooldownDays" type="number" min="1" max="60" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
            </div>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-3 py-2">Member</th>
                        <th class="px-3 py-2">Plan / Status</th>
                        <th class="px-3 py-2">Inactive</th>
                        <th class="px-3 py-2">Risk</th>
                        <th class="px-3 py-2">Last Visit</th>
                        <th class="px-3 py-2">Last Reminder</th>
                        <th class="px-3 py-2">AI Message Preview</th>
                        <th class="px-3 py-2">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse ($insights as $insight)
                        @php($member = $insight['member'])
                        <tr class="text-slate-200 align-top">
                            <td class="px-3 py-3">
                                <p class="font-semibold">{{ $member->name }}</p>
                                <p class="text-xs text-slate-400">{{ $member->email }}</p>
                                <p class="text-xs text-slate-500">{{ $member->phone }}</p>
                            </td>
                            <td class="px-3 py-3">
                                <p>{{ $member->plan }}</p>
                                <x-status-badge :value="$member->status" />
                            </td>
                            <td class="px-3 py-3 font-semibold text-slate-100">{{ $insight['days_inactive'] }} day(s)</td>
                            <td class="px-3 py-3">
                                @php($riskClass = $insight['risk_label'] === 'High' ? 'text-rose-300' : ($insight['risk_label'] === 'Medium' ? 'text-amber-300' : 'text-emerald-300'))
                                <p class="font-semibold {{ $riskClass }}">{{ $insight['risk_label'] }}</p>
                                <p class="text-xs text-slate-400">Score: {{ $insight['risk_score'] }}</p>
                            </td>
                            <td class="px-3 py-3 text-slate-400">{{ $insight['last_attendance_at']?->format('M d, Y h:i A') ?? 'No scan history' }}</td>
                            <td class="px-3 py-3 text-slate-400">{{ $insight['last_sent_at']?->diffForHumans() ?? 'Never' }}</td>
                            <td class="px-3 py-3 text-xs text-slate-300">
                                <p class="line-clamp-1 font-semibold text-slate-100">{{ $insight['message_subject'] }}</p>
                                <p class="mt-1 max-w-sm whitespace-pre-line text-slate-400">{{ \Illuminate\Support\Str::limit($insight['message_body'], 170) }}</p>
                            </td>
                            <td class="px-3 py-3">
                                @if (auth()->user()?->hasPermission('retention.send'))
                                    <button
                                        wire:click="sendReminder({{ $member->id }})"
                                        wire:confirm="Send We Miss You email to {{ $member->name }}?"
                                        class="rounded-lg border border-cyan-600/40 bg-cyan-600/20 px-2 py-1 text-xs text-cyan-200 hover:bg-cyan-600/30"
                                    >
                                        Send
                                    </button>
                                @else
                                    <span class="text-xs text-slate-500">No permission</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-3 py-10 text-center text-slate-400">No inactive members found for the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
