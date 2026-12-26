<?php

namespace Classivo\FrontOffice\Database\Seeders;

use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the front_office permissions with spatie/laravel-permission and grants them
 * to the roles listed in `classivo-front-office.grant_to_roles` (roles must exist).
 */
class FrontOfficePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionModel = config('permission.models.permission');
        $roleModel = config('permission.models.role');

        if (! $permissionModel || ! class_exists($permissionModel)) {
            return;
        }

        $guard = config('auth.defaults.guard', 'web');

        foreach (FrontOfficePermissions::all() as $name) {
            $permissionModel::findOrCreate($name, $guard);
        }

        foreach ((array) config('classivo-front-office.grant_to_roles', []) as $roleName) {
            $role = $roleModel::query()->where('name', $roleName)->where('guard_name', $guard)->first();
            $role?->givePermissionTo(FrontOfficePermissions::all());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
