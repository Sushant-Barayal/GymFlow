<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\AuthorizesDashboardPermissions;
use App\Models\Payment;
use App\Services\EsewaPaymentVerifier;
use App\Services\KhaltiPaymentVerifier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Transactions | GymFlow Admin')]
class FinanceTransactionsIndex extends Component
{
    use AuthorizesDashboardPermissions;
    use WithPagination;

    public bool $showCreateForm = false;

    public string $search = '';

    public string $statusFilter = 'All';

    public ?int $user_id = null;

    public string $reference = '';

    public string $amount = '0.00';

    public string $currency = 'USD';

    public string $status = 'pending';

    public ?string $due_date = null;

    public ?string $paid_at = null;

    public string $description = '';

    public function mount(): void
    {
        $this->due_date = now()->toDateString();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateForm(): void
    {
        $this->resetForm();
        $this->showCreateForm = true;
    }

    public function closeCreateForm(): void
    {
        $this->resetForm();
        $this->showCreateForm = false;
    }

    public function createTransaction(): void
    {
        $this->authorizeDashboardPermission('finance_transactions.create');

        $validated = $this->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'reference' => ['required', 'string', 'max:50', Rule::unique('payments', 'reference')],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'max:10'],
            'status' => ['required', Rule::in(['pending', 'paid', 'failed'])],
            'due_date' => ['nullable', 'date'],
            'paid_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $paidAt = $validated['paid_at'];

        if ($validated['status'] === 'paid' && $paidAt === null) {
            $paidAt = now()->toDateTimeString();
        }

        Payment::query()->create([
            'user_id' => $validated['user_id'],
            'reference' => $validated['reference'],
            'amount' => $validated['amount'],
            'currency' => strtoupper($validated['currency']),
            'status' => $validated['status'],
            'due_date' => $validated['due_date'],
            'paid_at' => $paidAt,
            'meta' => [
                'description' => $validated['description'] ?: null,
            ],
        ]);

        $this->closeCreateForm();

        session()->flash('success', 'Transaction recorded successfully.');
    }

    public function markPaid(int $paymentId): void
    {
        $this->authorizeDashboardPermission('finance_transactions.edit');

        $payment = Payment::query()->findOrFail($paymentId);

        $payment->update([
            'status' => 'paid',
            'paid_at' => $payment->paid_at ?? now(),
        ]);

        session()->flash('success', 'Transaction marked as paid.');
    }

    public function markPending(int $paymentId): void
    {
        $this->authorizeDashboardPermission('finance_transactions.edit');

        $payment = Payment::query()->findOrFail($paymentId);

        $payment->update([
            'status' => 'pending',
            'paid_at' => null,
        ]);

        session()->flash('success', 'Transaction marked as pending.');
    }

    public function deleteTransaction(int $paymentId): void
    {
        $this->authorizeDashboardPermission('finance_transactions.delete');

        Payment::query()->findOrFail($paymentId)->delete();

        session()->flash('success', 'Transaction deleted successfully.');
    }

    public function retryEsewaVerification(int $paymentId): void
    {
        $this->authorizeDashboardPermission('finance_transactions.edit');

        $payment = Payment::query()->findOrFail($paymentId);

        if (strtolower((string) data_get($payment->meta, 'provider', '')) !== 'esewa') {
            session()->flash('error', 'Retry verification is only available for eSewa payments.');

            return;
        }

        $result = app(EsewaPaymentVerifier::class)->verify($payment, null, 'admin_retry');

        if (! $result['ok']) {
            session()->flash('error', $result['message']);

            return;
        }

        session()->flash('success', 'eSewa verification retried successfully. Current status: '.$result['payment']->status.'.');
    }

    public function retryKhaltiVerification(int $paymentId): void
    {
        $this->authorizeDashboardPermission('finance_transactions.edit');

        $payment = Payment::query()->findOrFail($paymentId);

        if (strtolower((string) data_get($payment->meta, 'provider', '')) !== 'khalti') {
            session()->flash('error', 'Retry verification is only available for Khalti payments.');

            return;
        }

        $result = app(KhaltiPaymentVerifier::class)->verify($payment, null, 'admin_retry');

        if (! $result['ok']) {
            session()->flash('error', $result['message']);

            return;
        }

        session()->flash('success', 'Khalti verification retried successfully. Current status: '.$result['payment']->status.'.');
    }

    protected function resetForm(): void
    {
        $this->resetValidation();
        $this->user_id = null;
        $this->reference = '';
        $this->amount = '0.00';
        $this->currency = 'USD';
        $this->status = 'pending';
        $this->due_date = now()->toDateString();
        $this->paid_at = null;
        $this->description = '';
    }

    public function render()
    {
        $transactionsQuery = Payment::query()
            ->with('user')
            ->latest();

        if ($this->search !== '') {
            $transactionsQuery->where(function ($query): void {
                $query
                    ->where('reference', 'like', '%'.$this->search.'%')
                    ->orWhereHas('user', function ($userQuery): void {
                        $userQuery
                            ->where('name', 'like', '%'.$this->search.'%')
                            ->orWhere('email', 'like', '%'.$this->search.'%');
                    });
            });
        }

        if ($this->statusFilter !== 'All') {
            $transactionsQuery->where('status', strtolower($this->statusFilter));
        }

        return view('livewire.dashboard.finance-transactions-index', [
            'transactions' => $transactionsQuery->paginate(12),
            'users' => User::query()->orderBy('name')->limit(250)->get(['id', 'name', 'email']),
            'totalAmount' => (float) Payment::query()->sum('amount'),
            'paidAmount' => (float) Payment::query()->where('status', 'paid')->sum('amount'),
            'pendingAmount' => (float) Payment::query()->where('status', 'pending')->sum('amount'),
            'overdueCount' => Payment::query()
                ->where('status', 'pending')
                ->whereDate('due_date', '<', Carbon::today()->toDateString())
                ->count(),
        ]);
    }
}
