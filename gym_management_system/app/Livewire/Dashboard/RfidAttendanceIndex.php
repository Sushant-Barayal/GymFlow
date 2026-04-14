<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\AuthorizesDashboardPermissions;
use App\Models\RfidAttendanceLog;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('RFID Attendance | GymFlow Admin')]
class RfidAttendanceIndex extends Component
{
    use AuthorizesDashboardPermissions;
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'All';

    public ?string $dateFilter = null;

    public function mount(): void
    {
        $this->dateFilter = now()->toDateString();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDateFilter(): void
    {
        $this->resetPage();
    }

    public function clearDateFilter(): void
    {
        $this->dateFilter = null;
        $this->resetPage();
    }

    public function render()
    {
        $this->authorizeDashboardPermission('members.view');

        $logsQuery = RfidAttendanceLog::query()
            ->with('member')
            ->latest('scanned_at');

        if ($this->search !== '') {
            $term = $this->search;
            $logsQuery->where(function ($query) use ($term): void {
                $query
                    ->where('rfid_tag', 'like', '%'.$term.'%')
                    ->orWhere('device_id', 'like', '%'.$term.'%')
                    ->orWhereHas('member', function ($memberQuery) use ($term): void {
                        $memberQuery
                            ->where('name', 'like', '%'.$term.'%')
                            ->orWhere('email', 'like', '%'.$term.'%');
                    });
            });
        }

        if ($this->statusFilter !== 'All') {
            $logsQuery->where('access_status', strtolower($this->statusFilter));
        }

        if ($this->dateFilter !== null && $this->dateFilter !== '') {
            $logsQuery->whereDate('scanned_at', $this->dateFilter);
        }

        $today = now()->toDateString();

        return view('livewire.dashboard.rfid-attendance-index', [
            'logs' => $logsQuery->paginate(15),
            'todayScans' => RfidAttendanceLog::query()->whereDate('scanned_at', $today)->count(),
            'todayGranted' => RfidAttendanceLog::query()->whereDate('scanned_at', $today)->where('access_status', 'granted')->count(),
            'todayDenied' => RfidAttendanceLog::query()->whereDate('scanned_at', $today)->where('access_status', 'denied')->count(),
            'unknownTagDenials' => RfidAttendanceLog::query()->whereDate('scanned_at', $today)->where('denial_reason', 'unknown_tag')->count(),
        ]);
    }
}
