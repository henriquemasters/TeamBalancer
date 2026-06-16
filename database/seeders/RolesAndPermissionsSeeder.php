<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        Role::firstOrCreate(['name' => 'panel_user', 'guard_name' => 'web']);
        $member = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web']);

        $legacyPermissions = [
            'users.view',
            'users.approve',
            'employees.view',
            'employees.create',
            'employees.update',
            'employees.delete',
            'employee_incompatibilities.view',
            'employee_incompatibilities.create',
            'employee_incompatibilities.update',
            'employee_incompatibilities.delete',
            'distribution_runs.view',
            'distribution_runs.execute',
            'distribution_settings.manage',
        ];

        $shieldResources = [
            'DistributionRun',
            'DistributionSetting',
            'EmployeeIncompatibility',
            'Employee',
            'User',
            'Role',
        ];

        $shieldActions = [
            'ViewAny',
            'View',
            'Create',
            'Update',
            'Delete',
            'DeleteAny',
            'Restore',
            'ForceDelete',
            'ForceDeleteAny',
            'RestoreAny',
            'Replicate',
            'Reorder',
        ];

        $shieldPermissions = [];

        foreach ($shieldResources as $resource) {
            foreach ($shieldActions as $action) {
                $shieldPermissions[] = "{$action}:{$resource}";
            }
        }

        $shieldPagePermissions = [
            'View:DistributionAnalyticsDashboard',
            'View:SyncShieldPermissions',
        ];

        $permissions = array_values(array_unique([
            ...$legacyPermissions,
            ...$shieldPermissions,
            ...$shieldPagePermissions,
        ]));

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $superAdmin->syncPermissions($permissions);
        $member->syncPermissions([]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->command->info('Papeis e permissoes criados com sucesso!');
    }
}
