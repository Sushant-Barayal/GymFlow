<?php

use App\Models\HelpTicket;
use App\Models\Member;
use App\Models\MembershipApplication;
use App\Models\Payment;
use App\Models\PricingPlan;
use App\Models\Program;
use App\Models\Staff;
use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect(route('login', absolute: false), navigate: true);
    }

    public function sidebarCounts(): array
    {
        return [
            'members' => Member::query()->count(),
            'staff' => Staff::query()->count(),
            'programs' => Program::query()->count(),
            'pricing_plans' => PricingPlan::query()->count(),
            'pending_applications' => MembershipApplication::query()->where('status', 'Pending')->count(),
            'transactions' => Payment::query()->count(),
            'open_help_tickets' => HelpTicket::query()->whereNull('resolved_at')->count(),
        ];
    }

    public function canAccess(string $permission): bool
    {
        return (bool) auth()->user()?->hasPermission($permission);
    }

    public function homeRoute(): string
    {
        $routePermissions = [
            'dashboard.index' => 'dashboard.view',
            'dashboard.members' => 'members.view',
            'dashboard.rfid-attendance' => 'members.view',
            'dashboard.class-scheduling' => 'programs.view',
            'dashboard.pricing-plans' => 'pricing_plans.view',
            'dashboard.membership-applications' => 'membership_applications.view',
            'dashboard.retention' => 'retention.view',
            'dashboard.finance.reports' => 'finance_reports.view',
        ];

        foreach ($routePermissions as $routeName => $permissionKey) {
            if ($this->canAccess($permissionKey)) {
                return route($routeName);
            }
        }

        return route('profile');
    }
}; ?>

    <div x-data="{
            sidebarOpen: false,
            collapsed: localStorage.getItem('gf-sidebar-collapsed') === 'true',
            profileOpen: false,
            confirmLogout: false,
            toggleCollapse() {
                this.collapsed = !this.collapsed;
                localStorage.setItem('gf-sidebar-collapsed', this.collapsed);
            }
        }"
        class="fixed inset-0 z-40 pointer-events-none"
    >
        <div
            x-show="sidebarOpen"
            @click="sidebarOpen = false"
            class="pointer-events-auto fixed inset-0 bg-black/60 lg:hidden"
            x-transition.opacity
        ></div>

        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="pointer-events-auto fixed left-0 top-0 z-50 flex h-screen w-64 flex-col border-r border-slate-700/80 bg-[#0d1119] transition-all duration-300 lg:translate-x-0"
            :style="collapsed ? 'width: 5.25rem;' : ''"
        >
            @php($sidebarCounts = $this->sidebarCounts())

            <div class="flex h-16 items-center justify-between border-b border-slate-800 px-4">
                <a href="{{ $this->homeRoute() }}" wire:navigate class="flex items-center gap-2 overflow-hidden">
                    <div class="grid h-8 w-8 place-content-center rounded-lg bg-slate-100 text-slate-900 font-extrabold">G</div>
                    <span class="text-lg font-extrabold tracking-tight text-slate-50" x-show="!collapsed">GymFlow</span>
                </a>
                <button @click="toggleCollapse()" class="hidden rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-slate-200 lg:inline-flex" aria-label="Toggle sidebar width">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                    </svg>
                </button>
                <button @click="sidebarOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-slate-200 lg:hidden" aria-label="Close menu">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-5 text-sm">
                <div class="space-y-1">
                    <p class="px-2 text-xs font-semibold uppercase tracking-wider text-slate-500" x-show="!collapsed">Overview</p>
                    @if ($this->canAccess('dashboard.view'))
                        <a href="{{ route('dashboard.index') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.index') || request()->routeIs('dashboard') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <span class="inline-flex w-5 justify-center text-xs">DB</span><span x-show="!collapsed">Dashboard</span>
                        </a>
                    @endif
                    {{-- Non-required by interim report scope; kept as commented block without deletion.
                    @if ($this->canAccess('analytics.view'))
                        <a href="{{ route('dashboard.analytics') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.analytics') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}"><span class="inline-flex w-5 justify-center text-xs">AN</span><span x-show="!collapsed">Analytics</span></a>
                    @endif
                    --}}
                </div>

                <div class="mt-6 space-y-1">
                    <p class="px-2 text-xs font-semibold uppercase tracking-wider text-slate-500" x-show="!collapsed">Management</p>
                    @if ($this->canAccess('members.view'))
                        <a href="{{ route('dashboard.members') }}" wire:navigate class="flex items-center justify-between rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.members') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <span class="flex items-center gap-3"><span class="inline-flex w-5 justify-center text-xs">MB</span><span x-show="!collapsed">Members</span></span>
                            <span class="rounded-full bg-slate-700 px-2 py-0.5 text-xs text-slate-100" x-show="!collapsed">{{ $sidebarCounts['members'] }}</span>
                        </a>
                    @endif
                    @if ($this->canAccess('members.view'))
                        <a href="{{ route('dashboard.rfid-attendance') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.rfid-attendance') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <span class="inline-flex w-5 justify-center text-xs">RF</span><span x-show="!collapsed">RFID Attendance</span>
                        </a>
                    @endif
                    @if ($this->canAccess('programs.view'))
                        <a href="{{ route('dashboard.class-scheduling') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.class-scheduling') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <span class="inline-flex w-5 justify-center text-xs">CS</span><span x-show="!collapsed">Class Scheduling</span>
                        </a>
                    @endif
                    @if ($this->canAccess('programs.view'))
                        <a href="{{ route('dashboard.programs') }}" wire:navigate class="flex items-center justify-between rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.programs') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <span class="flex items-center gap-3"><span class="inline-flex w-5 justify-center text-xs">PG</span><span x-show="!collapsed">Programs</span></span>
                            <span class="rounded-full bg-slate-700 px-2 py-0.5 text-xs text-slate-100" x-show="!collapsed">{{ $sidebarCounts['programs'] }}</span>
                        </a>
                    @endif
                    @if ($this->canAccess('staff.view'))
                        <a href="{{ route('dashboard.staff') }}" wire:navigate class="flex items-center justify-between rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.staff') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <span class="flex items-center gap-3"><span class="inline-flex w-5 justify-center text-xs">ST</span><span x-show="!collapsed">Staffs</span></span>
                            <span class="rounded-full bg-slate-700 px-2 py-0.5 text-xs text-slate-100" x-show="!collapsed">{{ $sidebarCounts['staff'] }}</span>
                        </a>
                    @endif
                    {{-- Non-required by interim report scope; kept as commented block without deletion.
                    --}}
                    @if ($this->canAccess('pricing_plans.view'))
                        <a href="{{ route('dashboard.pricing-plans') }}" wire:navigate class="flex items-center justify-between rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.pricing-plans') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <span class="flex items-center gap-3"><span class="inline-flex w-5 justify-center text-xs">PR</span><span x-show="!collapsed">Pricing Plans</span></span>
                            <span class="rounded-full bg-slate-700 px-2 py-0.5 text-xs text-slate-100" x-show="!collapsed">{{ $sidebarCounts['pricing_plans'] }}</span>
                        </a>
                    @endif
                    @if ($this->canAccess('membership_applications.view'))
                        <a href="{{ route('dashboard.membership-applications') }}" wire:navigate class="flex items-center justify-between rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.membership-applications') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <span class="flex items-center gap-3"><span class="inline-flex w-5 justify-center text-xs">AP</span><span x-show="!collapsed">Membership Applications</span></span>
                            <span class="rounded-full bg-slate-700 px-2 py-0.5 text-xs text-slate-100" x-show="!collapsed">{{ $sidebarCounts['pending_applications'] }}</span>
                        </a>
                    @endif
                    @if ($this->canAccess('retention.view'))
                        <a href="{{ route('dashboard.retention') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.retention') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <span class="inline-flex w-5 justify-center text-xs">AI</span><span x-show="!collapsed">We Miss You</span>
                        </a>
                    @endif
                </div>

                <div class="mt-6 space-y-1">
                    <p class="px-2 text-xs font-semibold uppercase tracking-wider text-slate-500" x-show="!collapsed">Finance</p>
                    {{-- Non-required by interim report scope; kept as commented block without deletion.
                    @if ($this->canAccess('finance_overview.view'))
                        <a href="{{ route('dashboard.finance.overview') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.finance.overview') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}"><span class="inline-flex w-5 justify-center text-xs">OV</span><span x-show="!collapsed">Overview</span></a>
                    @endif
                    --}}
                    @if ($this->canAccess('finance_reports.view'))
                        <a href="{{ route('dashboard.finance.reports') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.finance.reports') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}"><span class="inline-flex w-5 justify-center text-xs">RP</span><span x-show="!collapsed">Reports</span></a>
                    @endif
                    {{-- Non-required by interim report scope; kept as commented block without deletion.
                    @if ($this->canAccess('finance_profit_loss.view'))
                        <a href="{{ route('dashboard.finance.profit-loss') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.finance.profit-loss') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}"><span class="inline-flex w-5 justify-center text-xs">PL</span><span x-show="!collapsed">Profit &amp; Loss</span></a>
                    @endif
                    @if ($this->canAccess('finance_transactions.view'))
                        <a href="{{ route('dashboard.finance.transactions') }}" wire:navigate class="flex items-center justify-between rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.finance.transactions') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <span class="flex items-center gap-3"><span class="inline-flex w-5 justify-center text-xs">TR</span><span x-show="!collapsed">Transactions</span></span>
                            <span class="rounded-full bg-slate-700 px-2 py-0.5 text-xs text-slate-100" x-show="!collapsed">{{ $sidebarCounts['transactions'] }}</span>
                        </a>
                    @endif
                    @if ($this->canAccess('finance_budgets.view'))
                        <a href="{{ route('dashboard.finance.budgets') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.finance.budgets') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}"><span class="inline-flex w-5 justify-center text-xs">BG</span><span x-show="!collapsed">Budgets</span></a>
                    @endif
                    --}}
                </div>

                {{-- Non-required by interim report scope; kept as commented block without deletion.
                <div class="mt-6 space-y-1">
                    <p class="px-2 text-xs font-semibold uppercase tracking-wider text-slate-500" x-show="!collapsed">System</p>
                    @if ($this->canAccess('settings.view'))
                        <a href="{{ route('dashboard.settings') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.settings') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}"><span class="inline-flex w-5 justify-center text-xs">SE</span><span x-show="!collapsed">Settings</span></a>
                    @endif
                    @if ($this->canAccess('roles.list'))
                        <a href="{{ route('dashboard.roles.index') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.roles.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}"><span class="inline-flex w-5 justify-center text-xs">RL</span><span x-show="!collapsed">Roles</span></a>
                    @endif
                    @if ($this->canAccess('help.view'))
                        <a href="{{ route('dashboard.help') }}" wire:navigate class="flex items-center justify-between rounded-xl px-3 py-2.5 transition {{ request()->routeIs('dashboard.help') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            <span class="flex items-center gap-3"><span class="inline-flex w-5 justify-center text-xs">HP</span><span x-show="!collapsed">Help</span></span>
                            <span class="rounded-full bg-slate-700 px-2 py-0.5 text-xs text-slate-100" x-show="!collapsed">{{ $sidebarCounts['open_help_tickets'] }}</span>
                        </a>
                    @endif
                </div>
                --}}
            </nav>
        </aside>

        <header class="pointer-events-auto fixed left-0 right-0 top-0 z-30 border-b border-slate-700/70 bg-[#0b1018]/95 backdrop-blur lg:left-64" :style="collapsed ? 'left: 5.25rem;' : ''">
            <div class="mx-auto flex h-16 max-w-[1440px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = true" class="rounded-xl border border-slate-700 p-2 text-slate-300 hover:bg-slate-800 lg:hidden" aria-label="Open menu">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M3 5a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 5a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm1 4a1 1 0 100 2h12a1 1 0 100-2H4z" clip-rule="evenodd" />
                        </svg>
                    </button>
                    <div class="hidden w-72 items-center gap-2 rounded-xl border border-slate-700 bg-slate-900 px-3 py-2 md:flex">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input type="text" readonly value="Search..." class="w-full border-none bg-transparent p-0 text-sm text-slate-400 focus:outline-none focus:ring-0">
                    </div>
                </div>

                <div class="relative" @click.outside="profileOpen = false">
                    <button @click="profileOpen = !profileOpen" class="flex items-center gap-3 rounded-xl border border-slate-700 bg-slate-900 px-3 py-2 text-left hover:bg-slate-800">
                        <span class="grid h-8 w-8 place-content-center rounded-full bg-slate-700 text-sm font-bold text-slate-100">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <span class="hidden sm:block">
                            <span class="block text-sm font-semibold text-slate-100">{{ auth()->user()->name }}</span>
                            <span class="block text-xs text-slate-400">{{ auth()->user()->email }}</span>
                        </span>
                        <x-status-badge :value="auth()->user()->role" class="hidden sm:inline-flex" />
                    </button>

                    <div x-show="profileOpen" x-transition class="absolute right-0 mt-2 w-56 rounded-xl border border-slate-700 bg-slate-900 p-1 shadow-xl">
                        <a href="{{ route('profile') }}" wire:navigate class="block rounded-lg px-3 py-2 text-sm text-slate-200 hover:bg-slate-800">Profile</a>
                        {{-- Non-required by interim report scope; kept as commented block without deletion.
                        @if ($this->canAccess('settings.view'))
                            <a href="{{ route('dashboard.settings') }}" wire:navigate class="block rounded-lg px-3 py-2 text-sm text-slate-200 hover:bg-slate-800">Settings</a>
                        @endif
                        --}}
                        <button @click="confirmLogout = true; profileOpen = false" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-rose-300 hover:bg-rose-950/30">Logout</button>
                    </div>
                </div>
            </div>
        </header>

        <div x-show="confirmLogout" x-transition.opacity class="pointer-events-auto fixed inset-0 z-[60] bg-black/70"></div>
        <div x-show="confirmLogout" x-transition class="pointer-events-auto fixed left-1/2 top-1/2 z-[61] w-[90vw] max-w-sm -translate-x-1/2 -translate-y-1/2 rounded-2xl border border-slate-700 bg-slate-900 p-5 shadow-2xl">
            <h3 class="text-lg font-semibold text-slate-100">Confirm logout</h3>
            <p class="mt-2 text-sm text-slate-400">Are you sure you want to log out of GymFlow Admin?</p>
            <div class="mt-5 flex justify-end gap-2">
                <button @click="confirmLogout = false" class="rounded-lg border border-slate-700 px-3 py-2 text-sm text-slate-300 hover:bg-slate-800">Cancel</button>
                <button wire:click="logout" @click="confirmLogout = false" class="rounded-lg bg-rose-600 px-3 py-2 text-sm font-semibold text-white hover:bg-rose-500">Logout</button>
            </div>
        </div>
    </div>

