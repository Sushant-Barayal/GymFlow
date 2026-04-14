<?php

namespace App\Livewire\Dashboard;

use App\Models\Payment;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Finance Overview | GymFlow Admin')]
class FinanceOverviewIndex extends Component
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

        $paidRevenue = (float) Payment::query()
            ->where('status', 'paid')
            ->whereDate('paid_at', '>=', $start->toDateString())
            ->sum('amount');

        $pendingReceivables = (float) Payment::query()
            ->where('status', 'pending')
            ->sum('amount');

        $overdueReceivables = (float) Payment::query()
            ->where('status', 'pending')
            ->whereDate('due_date', '<', now()->toDateString())
            ->sum('amount');

        $transactionsCount = Payment::query()
            ->whereDate('created_at', '>=', $start->toDateString())
            ->count();

        $collectionRateBase = $paidRevenue + $pendingReceivables;
        $collectionRate = $collectionRateBase > 0
            ? (int) round(($paidRevenue / $collectionRateBase) * 100)
            : 0;

        $monthlyTrendStart = now()->copy()->subMonths(5)->startOfMonth();

        $paidTransactions = Payment::query()
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->whereDate('paid_at', '>=', $monthlyTrendStart->toDateString())
            ->orderBy('paid_at')
            ->get();

        $paidByMonth = $paidTransactions->groupBy(
            fn (Payment $payment): string => $payment->paid_at?->format('Y-m') ?? 'unknown'
        );

        $monthlyTrend = collect(range(0, 5))->map(function (int $offset) use ($paidByMonth): array {
            $month = now()->copy()->subMonths(5 - $offset)->startOfMonth();
            $key = $month->format('Y-m');

            return [
                'label' => $month->format('M Y'),
                'amount' => (float) ($paidByMonth->get($key)?->sum('amount') ?? 0),
            ];
        });

        return view('livewire.dashboard.finance-overview-index', [
            'rangeOptions' => $this->rangeOptions(),
            'paidRevenue' => $paidRevenue,
            'pendingReceivables' => $pendingReceivables,
            'overdueReceivables' => $overdueReceivables,
            'transactionsCount' => $transactionsCount,
            'collectionRate' => $collectionRate,
            'monthlyTrend' => $monthlyTrend,
            'trendPeak' => max(1, (int) $monthlyTrend->max('amount')),
            'recentPayments' => Payment::query()->with('user')->latest()->limit(8)->get(),
        ]);
    }
}
