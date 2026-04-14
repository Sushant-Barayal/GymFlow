<div class="space-y-5" x-data="{ tab: 'members' }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-400">Welcome back! Here is what is happening at GymFlow today.</p>
        </div>
        <a href="{{ route('dashboard.members') }}" wire:navigate class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-white">Add Member</a>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="gf-panel p-4">
            <p class="text-sm text-slate-400">Total Members</p>
            <p class="mt-3 text-4xl font-extrabold text-slate-50">{{ number_format($totalMembers) }}</p>
            <p class="mt-2 text-xs text-emerald-300">+{{ $membersAddedThisMonth }} this month</p>
        </div>
        <div class="gf-panel p-4">
            <p class="text-sm text-slate-400">Active Members</p>
            <p class="mt-3 text-4xl font-extrabold text-slate-50">{{ number_format($activeMembers) }}</p>
            <p class="mt-2 text-xs text-sky-300">{{ $retentionRate }}% retention rate</p>
        </div>
        <div class="gf-panel p-4">
            <p class="text-sm text-slate-400">Classes Today</p>
            <p class="mt-3 text-4xl font-extrabold text-slate-50">{{ $classesToday }}</p>
            <p class="mt-2 text-xs text-amber-300">{{ $fullyBookedToday }} fully booked</p>
        </div>
        <div class="gf-panel p-4">
            <p class="text-sm text-slate-400">Monthly Revenue</p>
            <p class="mt-3 text-4xl font-extrabold text-slate-50">Rs {{ number_format($monthlyRevenue) }}</p>
            <p class="mt-2 text-xs {{ $monthlyRevenueChange >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">
                {{ $monthlyRevenueChange >= 0 ? '+' : '' }}{{ $monthlyRevenueChange }}% from last month
            </p>
        </div>
    </div>

    <div class="grid gap-4 xl:grid-cols-[2fr_1fr]">
        <div class="space-y-4">
            <div class="gf-panel p-2">
                <div class="grid grid-cols-2 rounded-xl bg-slate-800/70 p-1 text-sm font-semibold">
                    <button @click="tab = 'members'" :class="tab === 'members' ? 'bg-slate-600 text-slate-50' : 'text-slate-300'" class="rounded-lg px-3 py-2 transition">Recent Members</button>
                    <button @click="tab = 'classes'" :class="tab === 'classes' ? 'bg-slate-600 text-slate-50' : 'text-slate-300'" class="rounded-lg px-3 py-2 transition">Today's Classes</button>
                </div>
            </div>

            <div class="gf-panel p-4" x-show="tab === 'members'" x-transition>
                <h2 class="gf-title">Recent Members</h2>
                <p class="gf-subtitle">Latest membership registrations</p>
                <div class="mt-4 divide-y divide-slate-800">
                    @forelse ($recentMembers as $member)
                        <div class="flex items-center justify-between py-3">
                            <div>
                                <p class="font-semibold text-slate-100">{{ $member->name }}</p>
                                <p class="text-xs text-slate-400">{{ $member->plan }} · {{ $member->joined_at?->format('M d') }}</p>
                            </div>
                            <x-status-badge :value="$member->status" />
                        </div>
                    @empty
                        <p class="py-6 text-sm text-slate-400">No members available yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="gf-panel p-4" x-show="tab === 'classes'" x-transition>
                <h2 class="gf-title">Today's Classes</h2>
                <p class="gf-subtitle">Live schedule and occupancy snapshot</p>
                <div class="mt-4 space-y-3">
                    @forelse ($todaysClasses as $class)
                        <div class="rounded-xl border border-slate-800 bg-slate-950/60 p-3">
                            <div class="flex items-center justify-between">
                                <p class="font-semibold text-slate-100">{{ $class['name'] }}</p>
                                <p class="text-xs text-slate-400">{{ $class['time'] }}</p>
                            </div>
                            <p class="mt-1 text-xs text-slate-400">Trainer: {{ $class['trainer'] }}</p>
                            <p class="mt-1 text-xs text-emerald-300">Capacity: {{ $class['capacity'] }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">No classes are scheduled for today.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="gf-panel p-4">
                <h2 class="gf-title">Expiring Soon</h2>
                <p class="gf-subtitle">Memberships expiring this week</p>
                <div class="mt-4 space-y-3">
                    @forelse ($expiringSoon as $member)
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-semibold text-slate-100">{{ $member->name }}</p>
                                <p class="text-xs text-slate-400">{{ $member->plan }}</p>
                            </div>
                            <span class="rounded-full border border-slate-600 px-2 py-1 text-xs text-slate-300">{{ $member->joined_at?->addMonth()->format('M d') }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">No expiring memberships right now.</p>
                    @endforelse
                </div>
            </div>

            <div class="gf-panel p-4">
                <h2 class="gf-title">Quick Actions</h2>
                <div class="mt-4 space-y-2 text-sm">
                    <a href="{{ route('dashboard.members') }}" wire:navigate class="block w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-left text-slate-100 hover:bg-slate-800">Add New Member</a>
                    <a href="{{ route('dashboard.programs') }}" wire:navigate class="block w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-left text-slate-100 hover:bg-slate-800">Create Class</a>
                    <a href="{{ route('dashboard.finance.transactions') }}" wire:navigate class="block w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-left text-slate-100 hover:bg-slate-800">Record Payment</a>
                    <a href="{{ route('dashboard.finance.reports') }}" wire:navigate class="block w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-left text-slate-100 hover:bg-slate-800">View Reports</a>
                </div>
                <p class="mt-3 text-xs text-slate-500">Pending applications: {{ $pendingApplications }}</p>
            </div>

            <div class="gf-panel p-4">
                <h2 class="gf-title">Membership Breakdown</h2>
                <p class="gf-subtitle">Active plan distribution</p>
                <div class="mt-4 space-y-3">
                    @foreach ($breakdowns as $breakdown)
                        <div>
                            <div class="mb-1 flex items-center justify-between text-sm">
                                <span class="text-slate-200">{{ $breakdown['label'] }}</span>
                                <span class="text-slate-400">{{ $breakdown['count'] }} members</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-800">
                                <div class="h-2 rounded-full {{ $breakdown['barClass'] }}" style="width: {{ $breakdown['percent'] }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
