<?php

namespace App\Livewire\Dashboard;

use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Budgets | GymFlow Admin')]
class FinanceBudgetsIndex extends Component
{
    public string $budgetMonth = '';

    public array $budgets = [];

    public function mount(): void
    {
        $this->budgetMonth = now()->format('Y-m');
        $this->budgets = $this->storedBudgets();
    }

    public function addBudgetRow(): void
    {
        $this->budgets[] = [
            'category' => '',
            'amount' => '0.00',
        ];
    }

    public function removeBudgetRow(int $index): void
    {
        if (! isset($this->budgets[$index])) {
            return;
        }

        unset($this->budgets[$index]);
        $this->budgets = array_values($this->budgets);
    }

    public function saveBudgets(): void
    {
        $validated = $this->validate([
            'budgetMonth' => ['required', 'date_format:Y-m'],
            'budgets' => ['required', 'array', 'min:1'],
            'budgets.*.category' => ['required', 'string', 'max:100'],
            'budgets.*.amount' => ['required', 'numeric', 'min:0'],
        ]);

        $normalizedBudgets = collect($validated['budgets'])
            ->map(fn (array $item): array => [
                'category' => trim((string) $item['category']),
                'amount' => number_format((float) $item['amount'], 2, '.', ''),
            ])
            ->filter(fn (array $item): bool => $item['category'] !== '')
            ->values()
            ->all();

        $user = Auth::user();

        if (! $user) {
            return;
        }

        $settings = (array) ($user->settings ?? []);

        $settings['finance_budgets'] = $normalizedBudgets;
        $settings['finance_budget_month'] = $validated['budgetMonth'];

        $user->forceFill(['settings' => $settings])->save();

        $this->budgets = $normalizedBudgets;

        session()->flash('success', 'Budget plan saved successfully.');
    }

    protected function storedBudgets(): array
    {
        $settings = (array) (Auth::user()?->settings ?? []);
        $stored = $settings['finance_budgets'] ?? [];

        if (is_array($stored) && $stored !== []) {
            return array_values($stored);
        }

        return [
            ['category' => 'Payroll', 'amount' => '2000.00'],
            ['category' => 'Utilities', 'amount' => '600.00'],
            ['category' => 'Marketing', 'amount' => '800.00'],
        ];
    }

    public function render()
    {
        $monthStart = now()->startOfMonth();

        if (preg_match('/^\d{4}-\d{2}$/', $this->budgetMonth) === 1) {
            $monthStart = now()->createFromFormat('Y-m', $this->budgetMonth)->startOfMonth();
        }

        $monthEnd = $monthStart->copy()->endOfMonth();

        $expensePayments = Payment::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->whereNotNull('meta')
            ->get()
            ->filter(function (Payment $payment): bool {
                $type = strtolower((string) data_get($payment->meta, 'type'));
                $category = strtolower((string) data_get($payment->meta, 'category'));

                return $type === 'expense' || $category !== '';
            });

        $spentByCategory = $expensePayments
            ->groupBy(fn (Payment $payment): string => (string) data_get($payment->meta, 'category', 'Uncategorized'))
            ->map(fn ($items): float => (float) $items->sum('amount'));

        $categoryRows = collect($this->budgets)->map(function (array $item) use ($spentByCategory): array {
            $category = (string) ($item['category'] ?? '');
            $budgeted = (float) ($item['amount'] ?? 0);
            $spent = (float) $spentByCategory->get($category, 0);

            return [
                'category' => $category,
                'budgeted' => $budgeted,
                'spent' => $spent,
                'variance' => $budgeted - $spent,
            ];
        });

        $totalBudget = (float) $categoryRows->sum('budgeted');
        $totalSpent = (float) $categoryRows->sum('spent');

        return view('livewire.dashboard.finance-budgets-index', [
            'categoryRows' => $categoryRows,
            'totalBudget' => $totalBudget,
            'totalSpent' => $totalSpent,
            'remainingBudget' => $totalBudget - $totalSpent,
        ]);
    }
}
