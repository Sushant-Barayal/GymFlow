<?php

namespace App\Support;

class PermissionCatalog
{
    /**
     * @return array<int, array{key: string, label: string, actions: array<int, array{key: string, label: string}>}>
     */
    public static function modules(): array
    {
        return [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'actions' => [['key' => 'view', 'label' => 'View']]],
            ['key' => 'analytics', 'label' => 'Analytics', 'actions' => [['key' => 'view', 'label' => 'View']]],
            ['key' => 'members', 'label' => 'Members', 'actions' => [['key' => 'list', 'label' => 'List'], ['key' => 'view', 'label' => 'View'], ['key' => 'create', 'label' => 'Create'], ['key' => 'edit', 'label' => 'Edit'], ['key' => 'delete', 'label' => 'Delete']]],
            ['key' => 'staff', 'label' => 'Staff', 'actions' => [['key' => 'list', 'label' => 'List'], ['key' => 'view', 'label' => 'View'], ['key' => 'create', 'label' => 'Create'], ['key' => 'edit', 'label' => 'Edit'], ['key' => 'delete', 'label' => 'Delete']]],
            ['key' => 'programs', 'label' => 'Programs', 'actions' => [['key' => 'list', 'label' => 'List'], ['key' => 'view', 'label' => 'View'], ['key' => 'create', 'label' => 'Create'], ['key' => 'edit', 'label' => 'Edit'], ['key' => 'delete', 'label' => 'Delete']]],
            ['key' => 'program_taxonomy', 'label' => 'Program Levels & Tags', 'actions' => [['key' => 'list', 'label' => 'List'], ['key' => 'view', 'label' => 'View'], ['key' => 'create', 'label' => 'Create'], ['key' => 'edit', 'label' => 'Edit'], ['key' => 'delete', 'label' => 'Delete']]],
            ['key' => 'pricing_plans', 'label' => 'Pricing Plans', 'actions' => [['key' => 'list', 'label' => 'List'], ['key' => 'view', 'label' => 'View'], ['key' => 'create', 'label' => 'Create'], ['key' => 'edit', 'label' => 'Edit'], ['key' => 'delete', 'label' => 'Delete']]],
            ['key' => 'membership_applications', 'label' => 'Membership Applications', 'actions' => [['key' => 'list', 'label' => 'List'], ['key' => 'view', 'label' => 'View'], ['key' => 'approve', 'label' => 'Approve'], ['key' => 'reject', 'label' => 'Reject']]],
            ['key' => 'retention', 'label' => 'AI Retention', 'actions' => [['key' => 'view', 'label' => 'View'], ['key' => 'send', 'label' => 'Send We Miss You Alerts']]],
            ['key' => 'finance_overview', 'label' => 'Finance Overview', 'actions' => [['key' => 'view', 'label' => 'View']]],
            ['key' => 'finance_reports', 'label' => 'Finance Reports', 'actions' => [['key' => 'view', 'label' => 'View']]],
            ['key' => 'finance_profit_loss', 'label' => 'Finance Profit & Loss', 'actions' => [['key' => 'view', 'label' => 'View']]],
            ['key' => 'finance_transactions', 'label' => 'Finance Transactions', 'actions' => [['key' => 'list', 'label' => 'List'], ['key' => 'view', 'label' => 'View'], ['key' => 'create', 'label' => 'Create'], ['key' => 'edit', 'label' => 'Edit'], ['key' => 'delete', 'label' => 'Delete']]],
            ['key' => 'finance_budgets', 'label' => 'Finance Budgets', 'actions' => [['key' => 'view', 'label' => 'View']]],
            ['key' => 'settings', 'label' => 'Settings', 'actions' => [['key' => 'view', 'label' => 'View'], ['key' => 'edit', 'label' => 'Edit']]],
            ['key' => 'help', 'label' => 'Help', 'actions' => [['key' => 'list', 'label' => 'List'], ['key' => 'view', 'label' => 'View'], ['key' => 'edit', 'label' => 'Edit']]],
            ['key' => 'roles', 'label' => 'Roles', 'actions' => [['key' => 'list', 'label' => 'List'], ['key' => 'view', 'label' => 'View'], ['key' => 'create', 'label' => 'Create'], ['key' => 'edit', 'label' => 'Edit'], ['key' => 'delete', 'label' => 'Delete']]],
        ];
    }

    /**
     * @return array<int, array{module: string, action: string, key: string, label: string}>
     */
    public static function permissions(): array
    {
        $permissions = [];

        foreach (self::modules() as $module) {
            foreach ($module['actions'] as $action) {
                $permissions[] = [
                    'module' => $module['key'],
                    'action' => $action['key'],
                    'key' => $module['key'].'.'.$action['key'],
                    'label' => $module['label'].' - '.$action['label'],
                ];
            }
        }

        return $permissions;
    }

    /**
     * @return array<string, string>
     */
    public static function routePermissionMap(): array
    {
        return [
            'dashboard.index' => 'dashboard.view',
            'dashboard.analytics' => 'analytics.view',
            'dashboard.members' => 'members.view',
            'dashboard.rfid-attendance' => 'members.view',
            'dashboard.staff' => 'staff.view',
            'dashboard.class-scheduling' => 'programs.view',
            'dashboard.programs' => 'programs.view',
            'dashboard.program-taxonomy' => 'program_taxonomy.view',
            'dashboard.pricing-plans' => 'pricing_plans.view',
            'dashboard.membership-applications' => 'membership_applications.view',
            'dashboard.retention' => 'retention.view',
            'dashboard.finance.overview' => 'finance_overview.view',
            'dashboard.finance.reports' => 'finance_reports.view',
            'dashboard.finance.profit-loss' => 'finance_profit_loss.view',
            'dashboard.finance.transactions' => 'finance_transactions.view',
            'dashboard.finance.budgets' => 'finance_budgets.view',
            'dashboard.settings' => 'settings.view',
            'dashboard.help' => 'help.view',
            'dashboard.roles.index' => 'roles.list',
            'dashboard.roles.edit' => 'roles.edit',
        ];
    }
}
