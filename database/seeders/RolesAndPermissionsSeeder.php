<?php

namespace Database\Seeders;

use App\Constants\PermissionConstant;
use App\Constants\RoleConstant;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionConstant::ALL as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        $admin = Role::findOrCreate(RoleConstant::ROLE_ADMIN, 'web');
        $organizer = Role::findOrCreate(RoleConstant::ROLE_ORGANIZER, 'web');
        $participant = Role::findOrCreate(RoleConstant::ROLE_PARTICIPANT, 'web');

        $admin->syncPermissions(PermissionConstant::ALL);

        $organizer->syncPermissions([
            PermissionConstant::MANAGE_EVENTS,
            PermissionConstant::SCAN_ATTENDANCE,
            PermissionConstant::MANAGE_CATEGORIES,
            PermissionConstant::VIEW_ANALYTICS,
        ]);

        $participant->syncPermissions([]);
    }
}
