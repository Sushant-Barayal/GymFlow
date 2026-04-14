<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\AuthorizesDashboardPermissions;
use App\Models\ProgramLevel;
use App\Models\ProgramTag;
use App\Models\Program;
use App\Models\Staff;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Programs | GymFlow Admin')]
class ProgramsIndex extends Component
{
    use AuthorizesDashboardPermissions;
    use WithPagination;

    private const DAY_OPTIONS = [
        'Sunday',
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday',
    ];

    public bool $showCreateForm = false;

    public ?int $editingProgramId = null;

    public string $search = '';

    public string $statusFilter = 'All';

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public ?int $trainer_staff_id = null;

    public ?int $level_id = null;

    public array $tag_ids = [];

    public array $schedule_days = [];

    public string $duration_time = '60 mins';

    public int $capacity = 20;

    public bool $is_active = true;

    public ?int $editingLevelId = null;

    public string $level_name = '';

    public string $level_slug = '';

    public bool $level_is_active = true;

    public ?int $editingTagId = null;

    public string $tag_name = '';

    public string $tag_slug = '';

    public bool $tag_is_active = true;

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

    public function createProgram(): void
    {
        $this->authorizeDashboardPermission('programs.create');

        $validated = $this->validate($this->rules());

        $payload = $this->buildProgramPayload($validated);

        $program = Program::query()->create($payload);
        $program->tags()->sync($validated['tag_ids']);

        $this->closeCreateForm();

        session()->flash('success', 'Program created successfully.');
    }

    public function editProgram(int $programId): void
    {
        $this->authorizeDashboardPermission('programs.edit');

        $program = Program::query()->findOrFail($programId);

        $this->editingProgramId = $program->id;
        $this->name = $program->name;
        $this->slug = $program->slug;
        $this->description = (string) ($program->description ?? '');
        $this->trainer_staff_id = Staff::query()
            ->where('name', $program->trainer)
            ->where('role', 'Trainer')
            ->value('id');
        $this->level_id = $program->level_id;
        $this->tag_ids = $program->tags()->pluck('program_tags.id')->all();
        $this->schedule_days = $this->extractScheduleDays($program->schedule);
        $this->duration_time = $this->normalizeDurationTime($program->duration);
        $this->capacity = (int) $program->capacity;
        $this->is_active = (bool) $program->is_active;

        $this->showCreateForm = true;
    }

    public function updateProgram(): void
    {
        $this->authorizeDashboardPermission('programs.edit');

        if (! $this->editingProgramId) {
            return;
        }

        $validated = $this->validate($this->rules($this->editingProgramId));

        $payload = $this->buildProgramPayload($validated);

        $program = Program::query()->findOrFail($this->editingProgramId);
        $program->update($payload);
        $program->tags()->sync($validated['tag_ids']);

        $this->closeCreateForm();

        session()->flash('success', 'Program updated successfully.');
    }

    public function deleteProgram(int $programId): void
    {
        $this->authorizeDashboardPermission('programs.delete');

        Program::query()->findOrFail($programId)->delete();

        if ($this->editingProgramId === $programId) {
            $this->closeCreateForm();
        }

        session()->flash('success', 'Program deleted successfully.');
    }

    public function updatedName(string $value): void
    {
        if ($this->editingProgramId === null && $this->slug === '') {
            $this->slug = str($value)->slug()->value();
        }
    }

    public function saveLevel(): void
    {
        $this->authorizeDashboardPermission($this->editingLevelId ? 'program_taxonomy.edit' : 'program_taxonomy.create');

        $validated = $this->validate($this->levelRules());
        $payload = [
            'name' => $validated['level_name'],
            'slug' => $validated['level_slug'],
            'is_active' => $validated['level_is_active'],
        ];

        if ($this->editingLevelId) {
            ProgramLevel::query()->findOrFail($this->editingLevelId)->update($payload);
            session()->flash('success', 'Level updated successfully.');
        } else {
            ProgramLevel::query()->create($payload);
            session()->flash('success', 'Level created successfully.');
        }

        $this->resetLevelForm();
    }

    public function editLevel(int $levelId): void
    {
        $this->authorizeDashboardPermission('program_taxonomy.edit');

        $level = ProgramLevel::query()->findOrFail($levelId);

        $this->editingLevelId = $level->id;
        $this->level_name = $level->name;
        $this->level_slug = $level->slug;
        $this->level_is_active = (bool) $level->is_active;
    }

    public function deleteLevel(int $levelId): void
    {
        $this->authorizeDashboardPermission('program_taxonomy.delete');

        ProgramLevel::query()->findOrFail($levelId)->delete();

        if ($this->editingLevelId === $levelId) {
            $this->resetLevelForm();
        }

        session()->flash('success', 'Level deleted successfully.');
    }

    public function cancelLevelEdit(): void
    {
        $this->resetLevelForm();
    }

    public function saveTag(): void
    {
        $this->authorizeDashboardPermission($this->editingTagId ? 'program_taxonomy.edit' : 'program_taxonomy.create');

        $validated = $this->validate($this->tagRules());
        $payload = [
            'name' => $validated['tag_name'],
            'slug' => $validated['tag_slug'],
            'is_active' => $validated['tag_is_active'],
        ];

        if ($this->editingTagId) {
            ProgramTag::query()->findOrFail($this->editingTagId)->update($payload);
            session()->flash('success', 'Tag updated successfully.');
        } else {
            ProgramTag::query()->create($payload);
            session()->flash('success', 'Tag created successfully.');
        }

        $this->resetTagForm();
    }

    public function editTag(int $tagId): void
    {
        $this->authorizeDashboardPermission('program_taxonomy.edit');

        $tag = ProgramTag::query()->findOrFail($tagId);

        $this->editingTagId = $tag->id;
        $this->tag_name = $tag->name;
        $this->tag_slug = $tag->slug;
        $this->tag_is_active = (bool) $tag->is_active;
    }

    public function deleteTag(int $tagId): void
    {
        $this->authorizeDashboardPermission('program_taxonomy.delete');

        ProgramTag::query()->findOrFail($tagId)->delete();

        if ($this->editingTagId === $tagId) {
            $this->resetTagForm();
        }

        session()->flash('success', 'Tag deleted successfully.');
    }

    public function cancelTagEdit(): void
    {
        $this->resetTagForm();
    }

    public function updatedLevelName(string $value): void
    {
        if ($this->editingLevelId === null && $this->level_slug === '') {
            $this->level_slug = str($value)->slug()->value();
        }
    }

    public function updatedTagName(string $value): void
    {
        if ($this->editingTagId === null && $this->tag_slug === '') {
            $this->tag_slug = str($value)->slug()->value();
        }
    }

    protected function rules(?int $programId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('programs', 'slug')->ignore($programId)],
            'level_id' => ['nullable', 'exists:program_levels,id'],
            'tag_ids' => ['array'],
            'tag_ids.*' => ['integer', 'exists:program_tags,id'],
            'description' => ['nullable', 'string'],
            'trainer_staff_id' => ['nullable', 'integer', 'exists:staff,id'],
            'schedule_days' => ['required', 'array', 'min:1'],
            'schedule_days.*' => ['required', Rule::in(self::DAY_OPTIONS)],
            'duration_time' => ['required', 'string', 'max:60'],
            'capacity' => ['required', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function levelRules(): array
    {
        return [
            'level_name' => ['required', 'string', 'max:100'],
            'level_slug' => ['required', 'string', 'max:120', Rule::unique('program_levels', 'slug')->ignore($this->editingLevelId)],
            'level_is_active' => ['required', 'boolean'],
        ];
    }

    protected function tagRules(): array
    {
        return [
            'tag_name' => ['required', 'string', 'max:100'],
            'tag_slug' => ['required', 'string', 'max:120', Rule::unique('program_tags', 'slug')->ignore($this->editingTagId)],
            'tag_is_active' => ['required', 'boolean'],
        ];
    }

    protected function buildProgramPayload(array $validated): array
    {
        $trainerName = null;

        if (! empty($validated['trainer_staff_id'])) {
            $trainerName = Staff::query()
                ->whereKey($validated['trainer_staff_id'])
                ->where('role', 'Trainer')
                ->value('name');
        }

        return [
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'level_id' => $validated['level_id'],
            'description' => $validated['description'],
            'trainer' => $trainerName,
            'schedule' => collect($validated['schedule_days'])->implode(' / '),
            'duration' => $this->normalizeDurationValue($validated['duration_time']),
            'capacity' => $validated['capacity'],
            'is_active' => $validated['is_active'],
        ];
    }

    protected function extractScheduleDays(?string $schedule): array
    {
        if ($schedule === null || $schedule === '') {
            return [];
        }

        return collect(self::DAY_OPTIONS)
            ->filter(fn (string $day): bool => str_contains($schedule, $day))
            ->values()
            ->all();
    }

    protected function normalizeDurationTime(?string $duration): string
    {
        if ($duration === null || $duration === '') {
            return '60 mins';
        }

        $normalized = strtolower(trim($duration));

        if (preg_match('/^(\d+)\s*mins?$/', $normalized, $matches) === 1) {
            return $matches[1].' mins';
        }

        if (preg_match('/^(\d{1,2}):(\d{2})$/', $normalized, $matches) === 1) {
            $totalMinutes = ((int) $matches[1]) * 60 + (int) $matches[2];

            return $totalMinutes.' mins';
        }

        if (preg_match('/^\d+$/', $normalized) === 1) {
            return (int) $normalized.' mins';
        }

        return $duration;
    }

    protected function normalizeDurationValue(string $duration): string
    {
        return $this->normalizeDurationTime($duration);
    }

    protected function resetForm(): void
    {
        $this->resetValidation();
        $this->editingProgramId = null;
        $this->name = '';
        $this->slug = '';
        $this->level_id = null;
        $this->tag_ids = [];
        $this->description = '';
        $this->trainer_staff_id = null;
        $this->schedule_days = [];
        $this->duration_time = '60 mins';
        $this->capacity = 20;
        $this->is_active = true;
    }

    protected function resetLevelForm(): void
    {
        $this->resetValidation();
        $this->editingLevelId = null;
        $this->level_name = '';
        $this->level_slug = '';
        $this->level_is_active = true;
    }

    protected function resetTagForm(): void
    {
        $this->resetValidation();
        $this->editingTagId = null;
        $this->tag_name = '';
        $this->tag_slug = '';
        $this->tag_is_active = true;
    }

    public function render()
    {
        $programsQuery = Program::query()->with(['level', 'tags'])->latest();

        if ($this->search !== '') {
            $programsQuery->where(function ($query): void {
                $query
                    ->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('slug', 'like', '%'.$this->search.'%')
                    ->orWhere('trainer', 'like', '%'.$this->search.'%')
                    ->orWhere('schedule', 'like', '%'.$this->search.'%')
                    ->orWhereHas('level', function ($levelQuery): void {
                        $levelQuery->where('name', 'like', '%'.$this->search.'%');
                    })
                    ->orWhereHas('tags', function ($tagQuery): void {
                        $tagQuery->where('name', 'like', '%'.$this->search.'%');
                    });
            });
        }

        if ($this->statusFilter !== 'All') {
            $programsQuery->where('is_active', $this->statusFilter === 'Active');
        }

        return view('livewire.dashboard.programs-index', [
            'programs' => $programsQuery->paginate(10),
            'trainerOptions' => Staff::query()->where('role', 'Trainer')->where('status', 'Active')->orderBy('name')->get(),
            'levels' => ProgramLevel::query()->latest()->get(),
            'tags' => ProgramTag::query()->latest()->get(),
            'levelOptions' => ProgramLevel::query()->where('is_active', true)->orderBy('name')->get(),
            'tagOptions' => ProgramTag::query()->where('is_active', true)->orderBy('name')->get(),
            'dayOptions' => self::DAY_OPTIONS,
            'totalPrograms' => Program::query()->count(),
            'activePrograms' => Program::query()->where('is_active', true)->count(),
            'inactivePrograms' => Program::query()->where('is_active', false)->count(),
        ]);
    }
}
