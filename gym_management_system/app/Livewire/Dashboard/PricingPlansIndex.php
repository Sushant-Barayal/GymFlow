<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\AuthorizesDashboardPermissions;
use App\Models\PricingPlan;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Pricing Plans | GymFlow Admin')]
class PricingPlansIndex extends Component
{
    use AuthorizesDashboardPermissions;
    use WithPagination;

    public bool $showCreateForm = false;

    public ?int $editingPricingPlanId = null;

    public string $search = '';

    public string $statusFilter = 'All';

    public string $billingCycleFilter = 'All';

    public string $name = '';

    public string $slug = '';

    public string $price = '0.00';

    public string $billing_cycle = 'monthly';

    public string $featuresText = '';

    public bool $is_popular = false;

    public bool $is_active = true;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingBillingCycleFilter(): void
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

    public function createPricingPlan(): void
    {
        $this->authorizeDashboardPermission('pricing_plans.create');

        $validated = $this->validatedPayload();

        PricingPlan::query()->create($validated);

        $this->closeCreateForm();

        session()->flash('success', 'Pricing plan created successfully.');
    }

    public function editPricingPlan(int $pricingPlanId): void
    {
        $this->authorizeDashboardPermission('pricing_plans.edit');

        $pricingPlan = PricingPlan::query()->findOrFail($pricingPlanId);

        $this->editingPricingPlanId = $pricingPlan->id;
        $this->name = $pricingPlan->name;
        $this->slug = $pricingPlan->slug;
        $this->price = number_format((float) $pricingPlan->price, 2, '.', '');
        $this->billing_cycle = (string) ($pricingPlan->billing_cycle ?? 'monthly');
        $this->featuresText = collect($pricingPlan->features ?? [])->implode("\n");
        $this->is_popular = (bool) $pricingPlan->is_popular;
        $this->is_active = (bool) $pricingPlan->is_active;

        $this->showCreateForm = true;
    }

    public function updatePricingPlan(): void
    {
        $this->authorizeDashboardPermission('pricing_plans.edit');

        if (! $this->editingPricingPlanId) {
            return;
        }

        $validated = $this->validatedPayload($this->editingPricingPlanId);

        PricingPlan::query()->findOrFail($this->editingPricingPlanId)->update($validated);

        $this->closeCreateForm();

        session()->flash('success', 'Pricing plan updated successfully.');
    }

    public function deletePricingPlan(int $pricingPlanId): void
    {
        $this->authorizeDashboardPermission('pricing_plans.delete');

        PricingPlan::query()->findOrFail($pricingPlanId)->delete();

        if ($this->editingPricingPlanId === $pricingPlanId) {
            $this->closeCreateForm();
        }

        session()->flash('success', 'Pricing plan deleted successfully.');
    }

    public function updatedName(string $value): void
    {
        if ($this->editingPricingPlanId === null && $this->slug === '') {
            $this->slug = str($value)->slug()->value();
        }
    }

    protected function rules(?int $pricingPlanId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('pricing_plans', 'slug')->ignore($pricingPlanId)],
            'price' => ['required', 'numeric', 'min:0'],
            'billing_cycle' => ['required', Rule::in(['monthly', 'quarterly', 'yearly'])],
            'featuresText' => ['nullable', 'string'],
            'is_popular' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function validatedPayload(?int $pricingPlanId = null): array
    {
        $validated = $this->validate($this->rules($pricingPlanId));

        $features = collect(preg_split('/\r\n|\r|\n/', (string) $validated['featuresText']) ?: [])
            ->map(static fn (string $feature): string => trim($feature))
            ->filter(static fn (string $feature): bool => $feature !== '')
            ->values()
            ->all();

        return [
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'price' => $validated['price'],
            'billing_cycle' => $validated['billing_cycle'],
            'features' => $features,
            'is_popular' => $validated['is_popular'],
            'is_active' => $validated['is_active'],
        ];
    }

    protected function resetForm(): void
    {
        $this->resetValidation();
        $this->editingPricingPlanId = null;
        $this->name = '';
        $this->slug = '';
        $this->price = '0.00';
        $this->billing_cycle = 'monthly';
        $this->featuresText = '';
        $this->is_popular = false;
        $this->is_active = true;
    }

    public function render()
    {
        $pricingPlansQuery = PricingPlan::query()->latest();

        if ($this->search !== '') {
            $pricingPlansQuery->where(function ($query): void {
                $query
                    ->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('slug', 'like', '%'.$this->search.'%');
            });
        }

        if ($this->statusFilter !== 'All') {
            $pricingPlansQuery->where('is_active', $this->statusFilter === 'Active');
        }

        if ($this->billingCycleFilter !== 'All') {
            $pricingPlansQuery->where('billing_cycle', $this->billingCycleFilter);
        }

        return view('livewire.dashboard.pricing-plans-index', [
            'pricingPlans' => $pricingPlansQuery->paginate(10),
            'totalPlans' => PricingPlan::query()->count(),
            'activePlans' => PricingPlan::query()->where('is_active', true)->count(),
            'popularPlans' => PricingPlan::query()->where('is_popular', true)->count(),
        ]);
    }
}
