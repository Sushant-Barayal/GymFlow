<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\AuthorizesDashboardPermissions;
use App\Models\MembershipApplication;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Membership Applications | GymFlow Admin')]
class MembershipApplicationsIndex extends Component
{
    use AuthorizesDashboardPermissions;
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'All';

    public string $planFilter = 'All';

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

    public function approve(int $applicationId): void
    {
        $this->authorizeDashboardPermission('membership_applications.approve');

        $application = MembershipApplication::query()->findOrFail($applicationId);

        if ($application->status !== 'Pending') {
            session()->flash('error', 'Only pending applications can be approved.');

            return;
        }

        $application->update([
            'status' => 'Approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        session()->flash('success', 'Application approved successfully.');
    }

    public function reject(int $applicationId): void
    {
        $this->authorizeDashboardPermission('membership_applications.reject');

        $application = MembershipApplication::query()->findOrFail($applicationId);

        if ($application->status !== 'Pending') {
            session()->flash('error', 'Only pending applications can be rejected.');

            return;
        }

        $application->update([
            'status' => 'Rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        session()->flash('success', 'Application rejected successfully.');
    }

    public function render()
    {
        $applicationsQuery = MembershipApplication::query()->latest('applied_at');

        if ($this->search !== '') {
            $applicationsQuery->search($this->search);
        }

        if ($this->statusFilter !== 'All') {
            $applicationsQuery->where('status', $this->statusFilter);
        }

        if ($this->planFilter !== 'All') {
            $applicationsQuery->where('plan', $this->planFilter);
        }

        return view('livewire.dashboard.membership-applications-index', [
            'applications' => $applicationsQuery->paginate(10),
            'totalApplications' => MembershipApplication::query()->count(),
            'pendingApplications' => MembershipApplication::query()->where('status', 'Pending')->count(),
            'approvedApplications' => MembershipApplication::query()->where('status', 'Approved')->count(),
            'rejectedApplications' => MembershipApplication::query()->where('status', 'Rejected')->count(),
        ]);
    }
}
