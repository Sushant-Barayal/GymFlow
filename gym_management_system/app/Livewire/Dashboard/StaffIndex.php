<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\AuthorizesDashboardPermissions;
use App\Models\Staff;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Staff | GymFlow Admin')]
class StaffIndex extends Component
{
    use AuthorizesDashboardPermissions;
    use WithPagination;

    public bool $showCreateForm = false;

    public ?int $editingStaffId = null;

    public string $search = '';

    public string $statusFilter = 'All';

    public string $roleFilter = 'All';

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $role = 'Trainer';

    public string $status = 'Active';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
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

    public function createStaff(): void
    {
        $this->authorizeDashboardPermission('staff.create');

        $validated = $this->validatedPayload();

        Staff::query()->create([
            ...$validated,
            'joined_at' => now()->toDateString(),
        ]);

        $this->closeCreateForm();

        session()->flash('success', 'Staff added successfully.');
    }

    public function editStaff(int $staffId): void
    {
        $this->authorizeDashboardPermission('staff.edit');

        $staff = Staff::query()->findOrFail($staffId);

        $this->editingStaffId = $staff->id;
        $this->name = $staff->name;
        $this->email = $staff->email;
        $this->phone = $staff->phone;
        $this->role = $staff->role;
        $this->status = $staff->status;
        $this->showCreateForm = true;
    }

    public function updateStaff(): void
    {
        $this->authorizeDashboardPermission('staff.edit');

        if (! $this->editingStaffId) {
            return;
        }

        $validated = $this->validatedPayload($this->editingStaffId);

        Staff::query()->findOrFail($this->editingStaffId)->update($validated);

        $this->closeCreateForm();

        session()->flash('success', 'Staff updated successfully.');
    }

    public function deleteStaff(int $staffId): void
    {
        $this->authorizeDashboardPermission('staff.delete');

        Staff::query()->findOrFail($staffId)->delete();

        if ($this->editingStaffId === $staffId) {
            $this->closeCreateForm();
        }

        session()->flash('success', 'Staff deleted successfully.');
    }

    protected function rules(?int $staffId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('staff', 'email')->ignore($staffId)],
            'phone' => ['required', 'string', 'max:30'],
            'role' => ['required', Rule::in(['Admin', 'Manager', 'Trainer', 'Receptionist'])],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    protected function validatedPayload(?int $staffId = null): array
    {
        return $this->validate($this->rules($staffId));
    }

    protected function resetForm(): void
    {
        $this->resetValidation();
        $this->editingStaffId = null;
        $this->name = '';
        $this->email = '';
        $this->phone = '';
        $this->role = 'Trainer';
        $this->status = 'Active';
    }

    public function render()
    {
        $staffQuery = Staff::query()->latest('joined_at');

        if ($this->search !== '') {
            $staffQuery->search($this->search);
        }

        if ($this->statusFilter !== 'All') {
            $staffQuery->where('status', $this->statusFilter);
        }

        if ($this->roleFilter !== 'All') {
            $staffQuery->where('role', $this->roleFilter);
        }

        return view('livewire.dashboard.staff-index', [
            'staffMembers' => $staffQuery->paginate(10),
            'totalStaff' => Staff::query()->count(),
            'activeStaff' => Staff::query()->where('status', 'Active')->count(),
            'inactiveStaff' => Staff::query()->where('status', 'Inactive')->count(),
        ]);
    }
}
