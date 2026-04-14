<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (PermissionCatalog::permissions() as $permissionData) {
            Permission::query()->updateOrCreate(
                ['key' => $permissionData['key']],
                [
                    'module' => $permissionData['module'],
                    'action' => $permissionData['action'],
                    'label' => $permissionData['label'],
                ]
            );
        }

        $roleDefinitions = [
            [
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'Full platform access.',
                'is_system' => true,
                'permissions' => ['*'],
            ],
            [
                'name' => 'Manager',
                'slug' => 'manager',
                'description' => 'Operations management with limited system control.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view',
                    'analytics.view',
                    'members.list', 'members.view', 'members.create', 'members.edit',
                    'staff.list', 'staff.view', 'staff.create', 'staff.edit',
                    'programs.list', 'programs.view', 'programs.create', 'programs.edit',
                    'program_taxonomy.list', 'program_taxonomy.view', 'program_taxonomy.create', 'program_taxonomy.edit',
                    'pricing_plans.list', 'pricing_plans.view', 'pricing_plans.create', 'pricing_plans.edit',
                    'membership_applications.list', 'membership_applications.view', 'membership_applications.approve', 'membership_applications.reject',
                    'retention.view', 'retention.send',
                    'finance_overview.view', 'finance_reports.view', 'finance_profit_loss.view',
                    'finance_transactions.list', 'finance_transactions.view', 'finance_transactions.create', 'finance_transactions.edit',
                    'finance_budgets.view',
                    'help.list', 'help.view', 'help.edit',
                ],
            ],
            [
                'name' => 'Receptionist',
                'slug' => 'receptionist',
                'description' => 'Front desk operations access.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view',
                    'members.list', 'members.view', 'members.create', 'members.edit',
                    'membership_applications.list', 'membership_applications.view', 'membership_applications.approve', 'membership_applications.reject',
                    'retention.view', 'retention.send',
                    'finance_transactions.list', 'finance_transactions.view', 'finance_transactions.create', 'finance_transactions.edit',
                    'help.list', 'help.view',
                ],
            ],
            [
                'name' => 'Trainer',
                'slug' => 'trainer',
                'description' => 'Training operations access.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view',
                    'analytics.view',
                    'programs.list', 'programs.view',
                    'help.list', 'help.view',
                ],
            ],
            [
                'name' => 'Member',
                'slug' => 'member',
                'description' => 'Member API and profile access only.',
                'is_system' => true,
                'permissions' => [],
            ],
        ];

        $permissionIdsByKey = Permission::query()->pluck('id', 'key');

        foreach ($roleDefinitions as $roleDefinition) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $roleDefinition['slug']],
                [
                    'name' => $roleDefinition['name'],
                    'description' => $roleDefinition['description'],
                    'is_system' => $roleDefinition['is_system'],
                ]
            );

            if (in_array('*', $roleDefinition['permissions'], true)) {
                $role->permissions()->sync($permissionIdsByKey->values()->all());

                continue;
            }

            $rolePermissionIds = collect($roleDefinition['permissions'])
                ->map(fn (string $permissionKey): ?int => $permissionIdsByKey->get($permissionKey))
                ->filter()
                ->values()
                ->all();

            $role->permissions()->sync($rolePermissionIds);
        }

        User::query()->with('roles')->chunkById(200, function ($users): void {
            foreach ($users as $user) {
                /** @var User $user */
                $roleSlug = Str::of((string) $user->role)->lower()->replace(' ', '_')->value();

                if ($roleSlug === '') {
                    continue;
                }

                $role = Role::query()->where('slug', $roleSlug)->first();

                if (! $role) {
                    continue;
                }

                $user->roles()->syncWithoutDetaching([$role->id]);
            }
        });
    }
}
