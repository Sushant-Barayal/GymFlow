<?php

namespace App\Livewire\Dashboard;

use App\Models\Payment;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Profit & Loss | GymFlow Admin')]
class FinanceProfitLossIndex extends Component
{
    public string $range = '6m';

    protected function rangeStartDate(): Carbon
    {
        return match ($this->range) {
            '1m' => now()->subMonth()->startOfMonth(),
            '3m' => now()->subMonths(2)->startOfMonth(),
            default => now()->subMonths(5)->startOfMonth(),
        };
    }

    protected function rangeOptions(): array
    {
        return [
            '1m' => '1 Month',
            '3m' => '3 Months',
            '6m' => '6 Months',
        ];
    }

    public function render()
    {
        $start = $this->rangeStartDate();

        $income = (float) Payment::query()
            ->where('status', 'paid')
            ->whereDate('paid_at', '>=', $start->toDateString())
            ->sum('amount');

        $expensePayments = Payment::query()
            ->where('status', 'paid')
            ->whereDate('paid_at', '>=', $start->toDateString())
            ->whereNotNull('meta')
            ->get()
            ->filter(function (Payment $payment): bool {
                $type = strtolower((string) data_get($payment->meta, 'type'));
                $category = strtolower((string) data_get($payment->meta, 'category'));

                return $type === 'expense' || $category === 'expense';
            });

        $expenses = (float) $expensePayments->sum('amount');
        $netProfit = $income - $expenses;
        $profitMargin = $income > 0 ? (int) round(($netProfit / $income) * 100) : 0;

        $monthlyBreakdown = collect(range(0, 5))->map(function (int $offset): array {
            $monthStart = now()->copy()->subMonths(5 - $offset)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();

            $monthIncome = (float) Payment::query()
                ->where('status', 'paid')
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->sum('amount');

            $monthExpense = (float) Payment::query()
                ->where('status', 'paid')
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->whereNotNull('meta')
                ->get()
                ->filter(function (Payment $payment): bool {
                    $type = strtolower((string) data_get($payment->meta, 'type'));
                    $category = strtolower((string) data_get($payment->meta, 'category'));

                    return $type === 'expense' || $category === 'expense';
                })
                ->sum('amount');

            return [
                'label' => $monthStart->format('M Y'),
                'income' => $monthIncome,
                'expense' => $monthExpense,
                'net' => $monthIncome - $monthExpense,
            ];
        });

        return view('livewire.dashboard.finance-profit-loss-index', [
            'rangeOptions' => $this->rangeOptions(),
            'income' => $income,
            'expenses' => $expenses,
            'netProfit' => $netProfit,
            'profitMargin' => $profitMargin,
            'expenseTransactionCount' => $expensePayments->count(),
            'monthlyBreakdown' => $monthlyBreakdown,
            'hasExpenseData' => $expensePayments->isNotEmpty(),
        ]);
    }
}
