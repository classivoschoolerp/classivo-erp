<?php

namespace Classivo\Transport\Database\Seeders;

use Classivo\Transport\Support\TransportPermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates every transport permission (spatie/laravel-permission) and grants all
 * of them to the roles listed in config('transport.grant_to_roles'), creating
 * those roles if needed. Idempotent. Does nothing when spatie/laravel-permission
 * is not installed.
 */
class TransportPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionModel = config('permission.models.permission', Permission::class);
        $roleModel = config('permission.models.role', Role::class);

        if (! class_exists($permissionModel) || ! class_exists($roleModel)) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = array_map(
            fn (string $name) => $permissionModel::findOrCreate($name, 'web'),
            TransportPermissions::all(),
        );

        foreach ((array) config('transport.grant_to_roles', ['admin']) as $roleName) {
            $roleModel::findOrCreate($roleName, 'web')->givePermissionTo($permissions);
        }
    }
}
