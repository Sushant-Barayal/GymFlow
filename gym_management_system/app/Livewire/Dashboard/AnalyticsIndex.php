<?php

namespace App\Livewire\Dashboard;

use App\Models\ClassSession;
use App\Models\Member;
use App\Models\MembershipApplication;
use App\Models\Payment;
use App\Models\Program;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Analytics | GymFlow Admin')]
class AnalyticsIndex extends Component
{
    public string $range = '30d';

    protected function rangeStartDate(): Carbon
    {
        return match ($this->range) {
            '7d' => now()->subDays(6)->startOfDay(),
            '90d' => now()->subDays(89)->startOfDay(),
            default => now()->subDays(29)->startOfDay(),
        };
    }

    protected function rangeOptions(): array
    {
        return [
            '7d' => 'Last 7 Days',
            '30d' => 'Last 30 Days',
            '90d' => 'Last 90 Days',
        ];
    }

    public function render()
    {
        $start = $this->rangeStartDate();

        $memberTrendRows = Member::query()
            ->selectRaw('DATE(joined_at) as day, count(*) as total')
            ->whereDate('joined_at', '>=', $start->toDateString())
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $memberTrend = $memberTrendRows->map(fn ($row): array => [
            'day' => Carbon::parse((string) $row->day)->format('M d'),
            'total' => (int) $row->total,
        ])->values();

        $applicationStatusCounts = MembershipApplication::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $paymentStatusCounts = Payment::query()
            ->selectRaw('status, count(*) as total')
            ->where(function ($query) use ($start): void {
                $query
                    ->whereDate('created_at', '>=', $start->toDateString())
                    ->orWhereDate('paid_at', '>=', $start->toDateString());
            })
            ->groupBy('status')
            ->pluck('total', 'status');

        $classUtilization = ClassSession::query()
            ->with('program')
            ->withCount([
                'bookings as booked_count' => fn ($query) => $query->where('status', 'booked'),
            ])
            ->latest('starts_at')
            ->limit(8)
            ->get()
            ->map(function (ClassSession $session): array {
                $capacity = max(1, (int) $session->capacity);
                $booked = (int) $session->booked_count;
                $occupancy = (int) round(($booked / $capacity) * 100);

                return [
                    'title' => $session->title,
                    'program' => $session->program?->name,
                    'starts_at' => $session->starts_at?->format('M d, h:i A'),
                    'booked' => $booked,
                    'capacity' => $capacity,
                    'occupancy' => $occupancy,
                ];
            });

        return view('livewire.dashboard.analytics-index', [
            'rangeOptions' => $this->rangeOptions(),
            'membersAdded' => Member::query()->whereDate('joined_at', '>=', $start->toDateString())->count(),
            'applicationsAdded' => MembershipApplication::query()->whereDate('applied_at', '>=', $start->toDateString())->count(),
            'paidRevenue' => (float) Payment::query()
                ->where('status', 'paid')
                ->whereDate('paid_at', '>=', $start->toDateString())
                ->sum('amount'),
            'sessionsScheduled' => ClassSession::query()->whereDate('starts_at', '>=', $start->toDateString())->count(),
            'memberTrend' => $memberTrend,
            'memberTrendPeak' => max(1, (int) $memberTrend->max('total')),
            'applicationStatusCounts' => [
                'Pending' => (int) $applicationStatusCounts->get('Pending', 0),
                'Approved' => (int) $applicationStatusCounts->get('Approved', 0),
                'Rejected' => (int) $applicationStatusCounts->get('Rejected', 0),
            ],
            'paymentStatusCounts' => [
                'paid' => (int) $paymentStatusCounts->get('paid', 0),
                'pending' => (int) $paymentStatusCounts->get('pending', 0),
                'failed' => (int) $paymentStatusCounts->get('failed', 0),
            ],
            'classUtilization' => $classUtilization,
            'topPrograms' => Program::query()
                ->withCount('classSessions')
                ->orderByDesc('class_sessions_count')
                ->limit(5)
                ->get(),
        ]);
    }
}
