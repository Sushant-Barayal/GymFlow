<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\AuthorizesDashboardPermissions;
use App\Models\Member;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Members | GymFlow Admin')]
class MembersIndex extends Component
{
    use AuthorizesDashboardPermissions;
    use WithPagination;

    public bool $showCreateForm = false;

    public string $search = '';

    public string $statusFilter = 'All';

    public string $planFilter = 'All';

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $rfid_tag = '';

    public string $plan = 'Basic';

    public string $status = 'Active';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPlanFilter(): void
    {
        $this->resetPage();
    }

    public function createMember(): void
    {
        $this->authorizeDashboardPermission('members.create');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:members,email'],
            'phone' => ['required', 'string', 'max:30'],
            'rfid_tag' => ['nullable', 'string', 'max:80', 'unique:members,rfid_tag'],
            'plan' => ['required', Rule::in(['Basic', 'Standard', 'Premium'])],
            'status' => ['required', Rule::in(['Active', 'Expiring', 'Expired'])],
        ]);

        Member::query()->create([
            ...$validated,
            'rfid_tag' => $validated['rfid_tag'] !== '' ? trim((string) $validated['rfid_tag']) : null,
            'joined_at' => now()->toDateString(),
        ]);

        $this->reset(['name', 'email', 'phone', 'rfid_tag']);
        $this->plan = 'Basic';
        $this->status = 'Active';
        $this->showCreateForm = false;

        session()->flash('success', 'Member added successfully.');
    }

    public function render()
    {
        $membersQuery = Member::query()->latest('joined_at');

        if ($this->search !== '') {
            $membersQuery->search($this->search);
        }

        if ($this->statusFilter !== 'All') {
            $membersQuery->where('status', $this->statusFilter);
        }

        if ($this->planFilter !== 'All') {
            $membersQuery->where('plan', $this->planFilter);
        }

        return view('livewire.dashboard.members-index', [
            'members' => $membersQuery->paginate(10),
            'totalMembers' => Member::query()->count(),
            'activeMembers' => Member::query()->where('status', 'Active')->count(),
            'expiredMembers' => Member::query()->where('status', 'Expired')->count(),
        ]);
    }
}
