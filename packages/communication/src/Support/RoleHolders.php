<?php

namespace Classivo\Communication\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Users holding a role, tolerant of hosts that do not use spatie/laravel-permission
 * or have not created the role yet (an unknown role has no holders instead of
 * throwing).
 */
class RoleHolders
{
    /**
     * @param  string|array<int, string>  $roles
     * @return Collection<int, Model>
     */
    public static function of(string|array $roles): Collection
    {
        $userModel = config('classivo.user_model');
        $roleModel = config('permission.models.role');
        $names = array_values(array_filter((array) $roles));

        if ($names === [] || ! method_exists($userModel, 'scopeRole') || ! is_string($roleModel) || ! class_exists($roleModel)) {
            return collect();
        }

        $existing = $roleModel::query()->whereIn('name', $names)->pluck('name')->all();

        return $existing === [] ? collect() : $userModel::query()->role($existing)->get();
    }
}
