<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\AuthorizesDashboardPermissions;
use App\Models\ProgramLevel;
use App\Models\ProgramTag;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Program Levels & Tags | GymFlow Admin')]
class ProgramTaxonomyIndex extends Component
{
    use AuthorizesDashboardPermissions;

    public ?int $editingLevelId = null;

    public string $level_name = '';

    public string $level_slug = '';

    public bool $level_is_active = true;

    public ?int $editingTagId = null;

    public string $tag_name = '';

    public string $tag_slug = '';

    public bool $tag_is_active = true;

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
        return view('livewire.dashboard.program-taxonomy-index', [
            'levels' => ProgramLevel::query()->latest()->get(),
            'tags' => ProgramTag::query()->latest()->get(),
        ]);
    }
}
