<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\AuthorizesDashboardPermissions;
use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Edit Role | GymFlow Admin')]
class RoleEdit extends Component
{
    use AuthorizesDashboardPermissions;

    public Role $role;

    public string $name = '';

    public string $description = '';

    /**
     * @var array<int, string>
     */
    public array $selectedPermissions = [];

    /**
     * @var array<int, array{key: string, label: string, actions: array<int, array{key: string, label: string}>}>
     */
    public array $modules = [];

    public function mount(Role $role): void
    {
        $this->authorizeDashboardPermission('roles.edit');

        $this->role = $role->load('permissions');
        $this->name = $this->role->name;
        $this->description = (string) ($this->role->description ?? '');
        $this->selectedPermissions = $this->role->permissions->pluck('key')->values()->all();
        $this->modules = PermissionCatalog::modules();
    }

    public function saveRoleDetails(): void
    {
        $this->authorizeDashboardPermission('roles.edit');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('roles', 'name')->ignore($this->role->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $this->role->update([
            'name' => $validated['name'],
            'description' => $validated['description'],
        ]);

        session()->flash('success', 'Role details updated successfully.');
    }

    public function selectModule(string $moduleKey): void
    {
        $this->authorizeDashboardPermission('roles.edit');

        $next = collect($this->selectedPermissions)
            ->merge($this->modulePermissionKeys($moduleKey))
            ->unique()
            ->values()
            ->all();

        $this->selectedPermissions = $next;
    }

    public function clearModule(string $moduleKey): void
    {
        $this->authorizeDashboardPermission('roles.edit');

        $keys = $this->modulePermissionKeys($moduleKey);

        $this->selectedPermissions = collect($this->selectedPermissions)
            ->reject(fn (string $permission): bool => in_array($permission, $keys, true))
            ->values()
            ->all();
    }

    public function savePermissions(): void
    {
        $this->authorizeDashboardPermission('roles.edit');

        $availableKeys = Permission::query()->pluck('key')->all();

        $validated = $this->validate([
            'selectedPermissions' => ['array'],
            'selectedPermissions.*' => [Rule::in($availableKeys)],
        ]);

        $permissionIds = Permission::query()
            ->whereIn('key', $validated['selectedPermissions'])
            ->pluck('id')
            ->all();

        $this->role->permissions()->sync($permissionIds);

        session()->flash('success', 'Role permissions updated successfully.');
    }

    /**
     * @return array<int, string>
     */
    protected function modulePermissionKeys(string $moduleKey): array
    {
        $module = collect($this->modules)->firstWhere('key', $moduleKey);

        if (! is_array($module)) {
            return [];
        }

        return collect($module['actions'])
            ->map(fn (array $action): string => $module['key'].'.'.$action['key'])
            ->values()
            ->all();
    }

    public function render()
    {
        return view('livewire.dashboard.role-edit');
    }
}
