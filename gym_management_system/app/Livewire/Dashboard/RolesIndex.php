<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\AuthorizesDashboardPermissions;
use App\Models\Role;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Roles | GymFlow Admin')]
class RolesIndex extends Component
{
    use AuthorizesDashboardPermissions;

    public bool $showCreateForm = false;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public function openCreateForm(): void
    {
        $this->authorizeDashboardPermission('roles.create');

        $this->resetForm();
        $this->showCreateForm = true;
    }

    public function closeCreateForm(): void
    {
        $this->resetForm();
        $this->showCreateForm = false;
    }

    public function updatedName(string $value): void
    {
        if ($this->slug === '') {
            $this->slug = str($value)->lower()->snake()->value();
        }
    }

    public function createRole(): void
    {
        $this->authorizeDashboardPermission('roles.create');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:80', 'unique:roles,name'],
            'slug' => ['required', 'string', 'max:100', Rule::unique('roles', 'slug')],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        Role::query()->create([
            'name' => $validated['name'],
            'slug' => str($validated['slug'])->lower()->snake()->value(),
            'description' => $validated['description'],
            'is_system' => false,
        ]);

        $this->closeCreateForm();

        session()->flash('success', 'Role created successfully.');
    }

    protected function resetForm(): void
    {
        $this->resetValidation();
        $this->name = '';
        $this->slug = '';
        $this->description = '';
    }

    public function render()
    {
        return view('livewire.dashboard.roles-index', [
            'roles' => Role::query()
                ->withCount(['users', 'permissions'])
                ->orderBy('name')
                ->get(),
        ]);
    }
}
