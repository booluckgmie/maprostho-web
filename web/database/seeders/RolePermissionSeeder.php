<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /** area => abilities. `view` = read, `manage` = create/update/delete. */
    public const AREAS = ['members', 'payments', 'registrations', 'conferences', 'content'];

    /** Roles and what they may do. super_admin is allowed everything in the Gate. */
    public const ROLES = [
        'super_admin' => ['*'],
        'admin' => ['*'],
        'membership_officer' => ['members.view', 'members.manage', 'registrations.view', 'content.view', 'reveal-pii', 'export-data'],
        'treasurer' => ['payments.view', 'payments.manage', 'members.view', 'registrations.view', 'registrations.manage', 'export-data'],
        'editor' => ['content.view', 'content.manage', 'conferences.view', 'conferences.manage'],
        'member' => [],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $all = ['reveal-pii', 'export-data'];
        foreach (self::AREAS as $area) {
            $all[] = "{$area}.view";
            $all[] = "{$area}.manage";
        }

        foreach ($all as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (self::ROLES as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions === ['*'] ? $all : $permissions);
        }
    }
}
