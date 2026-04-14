<?php

namespace App\Livewire\Dashboard;

use App\Models\Member;
use App\Models\MembershipApplication;
use App\Models\Payment;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Finance Reports | GymFlow Admin')]
class FinanceReportsIndex extends Component
{
    public string $window = '6m';

    protected function windowStartDate(): Carbon
    {
        return match ($this->window) {
            '3m' => now()->subMonths(2)->startOfMonth(),
            '12m' => now()->subMonths(11)->startOfMonth(),
            default => now()->subMonths(5)->startOfMonth(),
        };
    }

    protected function windowOptions(): array
    {
        return [
            '3m' => '3 Months',
            '6m' => '6 Months',
            '12m' => '12 Months',
        ];
    }

    public function render()
    {
        $start = $this->windowStartDate();
        $monthCount = match ($this->window) {
            '3m' => 3,
            '12m' => 12,
            default => 6,
        };

        $paidTransactions = Payment::query()
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->whereDate('paid_at', '>=', $start->toDateString())
            ->orderBy('paid_at')
            ->get();

        $paidByMonth = $paidTransactions->groupBy(
            fn (Payment $payment): string => $payment->paid_at?->format('Y-m') ?? 'unknown'
        );

        $monthlyRevenue = collect(range(0, $monthCount - 1))->map(function (int $offset) use ($monthCount, $paidByMonth): array {
            $month = now()->copy()->subMonths(($monthCount - 1) - $offset)->startOfMonth();
            $key = $month->format('Y-m');
            $amount = (float) ($paidByMonth->get($key)?->sum('amount') ?? 0);

            return [
                'label' => $month->format('M Y'),
                'amount' => $amount,
                'transactions' => (int) ($paidByMonth->get($key)?->count() ?? 0),
            ];
        });

        $pendingByUser = Payment::query()
            ->with('user')
            ->where('status', 'pending')
            ->get()
            ->groupBy('user_id')
            ->map(function ($items): array {
                $first = $items->first();

                return [
                    'name' => $first?->user?->name ?? 'Unknown User',
                    'amount' => (float) $items->sum('amount'),
                    'count' => $items->count(),
                ];
            })
            ->sortByDesc('amount')
            ->take(8)
            ->values();

        $planSummary = Member::query()
            ->selectRaw('plan, count(*) as total')
            ->groupBy('plan')
            ->orderByDesc('total')
            ->get();

        $applicationSummary = MembershipApplication::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('livewire.dashboard.finance-reports-index', [
            'windowOptions' => $this->windowOptions(),
            'monthlyRevenue' => $monthlyRevenue,
            'totalRevenue' => (float) $monthlyRevenue->sum('amount'),
            'totalTransactions' => (int) $monthlyRevenue->sum('transactions'),
            'pendingByUser' => $pendingByUser,
            'planSummary' => $planSummary,
            'applicationSummary' => [
                'Pending' => (int) $applicationSummary->get('Pending', 0),
                'Approved' => (int) $applicationSummary->get('Approved', 0),
                'Rejected' => (int) $applicationSummary->get('Rejected', 0),
            ],
        ]);
    }
}
