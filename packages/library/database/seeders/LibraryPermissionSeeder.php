<?php

namespace Classivo\Library\Database\Seeders;

use Classivo\Library\Support\LibraryPermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the library permissions with spatie/laravel-permission and grants them
 * to the roles listed in `classivo-library.grant_to_roles` (roles must exist).
 */
class LibraryPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionModel = config('permission.models.permission');
        $roleModel = config('permission.models.role');

        if (! $permissionModel || ! class_exists($permissionModel)) {
            return;
        }

        $guard = config('auth.defaults.guard', 'web');

        foreach (LibraryPermissions::all() as $name) {
            $permissionModel::findOrCreate($name, $guard);
        }

        foreach ((array) config('classivo-library.grant_to_roles', []) as $roleName) {
            $role = $roleModel::query()->where('name', $roleName)->where('guard_name', $guard)->first();
            $role?->givePermissionTo(LibraryPermissions::all());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
