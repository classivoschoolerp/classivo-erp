<?php

namespace Classivo\Hostel\Database\Seeders;

use Classivo\Hostel\Support\HostelPermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the hostel permissions with spatie/laravel-permission and grants them
 * to the roles listed in `classivo-hostel.grant_to_roles` (roles must exist).
 */
class HostelPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionModel = config('permission.models.permission');
        $roleModel = config('permission.models.role');

        if (! $permissionModel || ! class_exists($permissionModel)) {
            return;
        }

        $guard = config('auth.defaults.guard', 'web');

        foreach (HostelPermissions::all() as $name) {
            $permissionModel::findOrCreate($name, $guard);
        }

        foreach ((array) config('classivo-hostel.grant_to_roles', []) as $roleName) {
            $role = $roleModel::query()->where('name', $roleName)->where('guard_name', $guard)->first();
            $role?->givePermissionTo(HostelPermissions::all());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
