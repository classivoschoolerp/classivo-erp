<?php

namespace Classivo\Communication\Database\Seeders;

use Classivo\Communication\Support\CommunicationPermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the communication permissions with spatie/laravel-permission and grants
 * them to the roles listed in `classivo-communication.grant_to_roles` (the roles
 * must exist). Nothing is granted to anyone otherwise: deny by default.
 */
class CommunicationPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionModel = config('permission.models.permission');
        $roleModel = config('permission.models.role');

        if (! $permissionModel || ! class_exists($permissionModel)) {
            return;
        }

        $guard = config('auth.defaults.guard', 'web');

        foreach (CommunicationPermissions::all() as $name) {
            $permissionModel::findOrCreate($name, $guard);
        }

        foreach ((array) config('classivo-communication.grant_to_roles', []) as $roleName) {
            $role = $roleModel::query()->where('name', $roleName)->where('guard_name', $guard)->first();
            $role?->givePermissionTo(CommunicationPermissions::all());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
