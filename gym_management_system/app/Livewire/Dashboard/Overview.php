<?php

namespace App\Livewire\Dashboard;

use App\Models\ClassSession;
use App\Models\Member;
use App\Models\MembershipApplication;
use App\Models\Payment;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard | GymFlow Admin')]
class Overview extends Component
{
    public function render()
    {
        $todayStart = now()->copy()->startOfDay();
        $todayEnd = now()->copy()->endOfDay();
        $monthStart = now()->copy()->startOfMonth();
        $monthEnd = now()->copy()->endOfMonth();
        $previousMonthStart = now()->copy()->subMonth()->startOfMonth();
        $previousMonthEnd = now()->copy()->subMonth()->endOfMonth();

        $totalMembers = Member::query()->count();
        $activeMembers = Member::query()->where('status', 'Active')->count();
        $retentionRate = $totalMembers > 0
            ? (int) round(($activeMembers / $totalMembers) * 100)
            : 0;

        $membersAddedThisMonth = Member::query()
            ->whereDate('joined_at', '>=', $monthStart->toDateString())
            ->count();

        $expiringSoon = Member::query()
            ->where('status', 'Expiring')
            ->orderBy('joined_at', 'asc')
            ->limit(3)
            ->get();

        $recentMembers = Member::query()
            ->latest('joined_at')
            ->limit(5)
            ->get();

        $membershipCounts = Member::query()
            ->selectRaw('plan, count(*) as total')
            ->groupBy('plan')
            ->pluck('total', 'plan');

        $totalPlans = max(1, $membershipCounts->sum());

        $todaySessions = ClassSession::query()
            ->withCount([
                'bookings as booked_slots' => fn ($query) => $query->where('status', 'booked'),
            ])
            ->whereBetween('starts_at', [$todayStart, $todayEnd])
            ->orderBy('starts_at')
            ->get();

        $classesToday = $todaySessions->count();
        $fullyBookedToday = $todaySessions->filter(
            fn (ClassSession $session): bool => (int) $session->booked_slots >= (int) $session->capacity
        )->count();

        $todaysClasses = $todaySessions
            ->take(5)
            ->map(fn (ClassSession $session): array => [
                'name' => $session->title,
                'time' => $session->starts_at?->format('h:i A') ?? '-',
                'trainer' => (string) ($session->trainer ?? 'TBD'),
                'capacity' => $session->booked_slots.'/'.$session->capacity,
            ])
            ->values()
            ->all();

        $monthlyRevenue = (float) Payment::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->sum('amount');

        $previousMonthlyRevenue = (float) Payment::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$previousMonthStart, $previousMonthEnd])
            ->sum('amount');

        $monthlyRevenueChange = $previousMonthlyRevenue > 0
            ? (int) round((($monthlyRevenue - $previousMonthlyRevenue) / $previousMonthlyRevenue) * 100)
            : ($monthlyRevenue > 0 ? 100 : 0);

        $pendingApplications = MembershipApplication::query()->where('status', 'Pending')->count();

        return view('livewire.dashboard.overview', [
            'totalMembers' => $totalMembers,
            'activeMembers' => $activeMembers,
            'retentionRate' => $retentionRate,
            'membersAddedThisMonth' => $membersAddedThisMonth,
            'classesToday' => $classesToday,
            'fullyBookedToday' => $fullyBookedToday,
            'monthlyRevenue' => $monthlyRevenue,
            'monthlyRevenueChange' => $monthlyRevenueChange,
            'pendingApplications' => $pendingApplications,
            'recentMembers' => $recentMembers,
            'todaysClasses' => $todaysClasses,
            'expiringSoon' => $expiringSoon,
            'breakdowns' => [
                [
                    'label' => 'Premium',
                    'count' => $membershipCounts->get('Premium', 0),
                    'percent' => (int) round(($membershipCounts->get('Premium', 0) / $totalPlans) * 100),
                    'barClass' => 'bg-emerald-500',
                ],
                [
                    'label' => 'Standard',
                    'count' => $membershipCounts->get('Standard', 0),
                    'percent' => (int) round(($membershipCounts->get('Standard', 0) / $totalPlans) * 100),
                    'barClass' => 'bg-sky-500',
                ],
                [
                    'label' => 'Basic',
                    'count' => $membershipCounts->get('Basic', 0),
                    'percent' => (int) round(($membershipCounts->get('Basic', 0) / $totalPlans) * 100),
                    'barClass' => 'bg-amber-500',
                ],
            ],
        ]);
    }
}
