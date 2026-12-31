<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = ['dashboard.view', 'members.view', 'members.create', 'members.update', 'dues.view', 'dues.configure', 'dues.generate', 'payments.view', 'payments.record', 'payments.verify', 'expenses.view', 'expenses.create', 'expenses.submit', 'expenses.approve', 'expenses.reject', 'expenses.disburse', 'budgets.view', 'budgets.manage', 'budgets.approve', 'welfare.view', 'welfare.manage', 'welfare.disburse', 'reports.view', 'reports.generate', 'reports.approve', 'reports.publish', 'accounting.close', 'audit.view'];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roles = [
            'President' => $permissions,
            'Treasurer' => ['dashboard.view', 'dues.view', 'dues.configure', 'payments.view', 'payments.record', 'payments.verify', 'expenses.view', 'expenses.create', 'expenses.submit', 'expenses.disburse', 'budgets.view', 'budgets.manage', 'welfare.view', 'welfare.disburse', 'reports.view', 'reports.generate', 'accounting.close'],
            'Financial Secretary' => ['dashboard.view', 'members.view', 'members.create', 'members.update', 'dues.view', 'dues.configure', 'dues.generate', 'payments.view', 'payments.record', 'payments.verify', 'expenses.view', 'expenses.create', 'expenses.submit', 'budgets.view', 'budgets.manage', 'reports.view', 'reports.generate'],
            'Auditor' => ['dashboard.view', 'members.view', 'dues.view', 'payments.view', 'expenses.view', 'budgets.view', 'welfare.view', 'reports.view', 'audit.view'],
            'Welfare Officer' => ['dashboard.view', 'members.view', 'expenses.view', 'welfare.view', 'welfare.manage', 'welfare.disburse'],
            'Welfare Committee' => ['dashboard.view', 'members.view', 'welfare.view', 'welfare.manage', 'welfare.disburse'],
            'Member' => [],
        ];

        foreach ($roles as $name => $rolePermissions) {
            Role::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ])->syncPermissions($rolePermissions);
        }
    }
}
