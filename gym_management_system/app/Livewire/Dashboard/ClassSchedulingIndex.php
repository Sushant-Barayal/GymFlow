<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\AuthorizesDashboardPermissions;
use App\Models\ClassSession;
use App\Models\Program;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Class Scheduling | GymFlow Admin')]
class ClassSchedulingIndex extends Component
{
    use AuthorizesDashboardPermissions;
    use WithPagination;

    public bool $showCreateForm = false;

    public ?int $editingSessionId = null;

    public string $search = '';

    public string $statusFilter = 'All';

    public ?int $program_id = null;

    public string $title = '';

    public string $trainer = '';

    public string $starts_at = '';

    public string $ends_at = '';

    public int $capacity = 20;

    public string $status = 'scheduled';

    public function mount(): void
    {
        $this->starts_at = now()->addDay()->format('Y-m-d\TH:i');
        $this->ends_at = now()->addDay()->addHour()->format('Y-m-d\TH:i');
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
        $this->authorizeDashboardPermission('programs.create');

        $this->resetForm();
        $this->showCreateForm = true;
    }

    public function closeCreateForm(): void
    {
        $this->resetForm();
        $this->showCreateForm = false;
    }

    public function createClassSession(): void
    {
        $this->authorizeDashboardPermission('programs.create');

        $validated = $this->validate($this->rules());

        ClassSession::query()->create($this->buildPayload($validated));

        $this->closeCreateForm();

        session()->flash('success', 'Class session created successfully.');
    }

    public function editClassSession(int $sessionId): void
    {
        $this->authorizeDashboardPermission('programs.edit');

        $session = ClassSession::query()->findOrFail($sessionId);

        $this->editingSessionId = $session->id;
        $this->program_id = $session->program_id;
        $this->title = $session->title;
        $this->trainer = (string) ($session->trainer ?? '');
        $this->starts_at = $session->starts_at?->format('Y-m-d\TH:i') ?? '';
        $this->ends_at = $session->ends_at?->format('Y-m-d\TH:i') ?? '';
        $this->capacity = (int) ($session->capacity ?? 20);
        $this->status = (string) ($session->status ?? 'scheduled');
        $this->showCreateForm = true;
    }

    public function updateClassSession(): void
    {
        $this->authorizeDashboardPermission('programs.edit');

        if (! $this->editingSessionId) {
            return;
        }

        $validated = $this->validate($this->rules());

        ClassSession::query()->findOrFail($this->editingSessionId)
            ->update($this->buildPayload($validated));

        $this->closeCreateForm();

        session()->flash('success', 'Class session updated successfully.');
    }

    public function deleteClassSession(int $sessionId): void
    {
        $this->authorizeDashboardPermission('programs.delete');

        ClassSession::query()->findOrFail($sessionId)->delete();

        if ($this->editingSessionId === $sessionId) {
            $this->closeCreateForm();
        }

        session()->flash('success', 'Class session deleted successfully.');
    }

    protected function rules(): array
    {
        return [
            'program_id' => ['nullable', 'exists:programs,id'],
            'title' => ['required', 'string', 'max:255'],
            'trainer' => ['nullable', 'string', 'max:120'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'capacity' => ['required', 'integer', 'min:1'],
            'status' => ['required', Rule::in(['scheduled', 'active', 'cancelled', 'completed'])],
        ];
    }

    protected function buildPayload(array $validated): array
    {
        return [
            'program_id' => $validated['program_id'] ?? null,
            'title' => $validated['title'],
            'trainer' => $validated['trainer'] !== '' ? $validated['trainer'] : null,
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'] !== '' ? $validated['ends_at'] : null,
            'capacity' => $validated['capacity'],
            'status' => $validated['status'],
        ];
    }

    protected function resetForm(): void
    {
        $this->resetValidation();
        $this->editingSessionId = null;
        $this->program_id = null;
        $this->title = '';
        $this->trainer = '';
        $this->starts_at = now()->addDay()->format('Y-m-d\TH:i');
        $this->ends_at = now()->addDay()->addHour()->format('Y-m-d\TH:i');
        $this->capacity = 20;
        $this->status = 'scheduled';
    }

    public function render()
    {
        $query = ClassSession::query()->with('program')->latest('starts_at');

        if ($this->search !== '') {
            $query->where(function ($builder): void {
                $builder
                    ->where('title', 'like', '%'.$this->search.'%')
                    ->orWhere('trainer', 'like', '%'.$this->search.'%')
                    ->orWhereHas('program', function ($programQuery): void {
                        $programQuery->where('name', 'like', '%'.$this->search.'%');
                    });
            });
        }

        if ($this->statusFilter !== 'All') {
            $query->where('status', strtolower($this->statusFilter));
        }

        return view('livewire.dashboard.class-scheduling-index', [
            'sessions' => $query->paginate(12),
            'programOptions' => Program::query()->orderBy('name')->get(['id', 'name']),
            'totalSessions' => ClassSession::query()->count(),
            'activeSessions' => ClassSession::query()->where('status', 'active')->count(),
            'scheduledSessions' => ClassSession::query()->where('status', 'scheduled')->count(),
            'cancelledSessions' => ClassSession::query()->where('status', 'cancelled')->count(),
        ]);
    }
}
