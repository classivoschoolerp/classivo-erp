<?php

namespace Classivo\Transport\Support;

/**
 * Permission names used by the transport package (spatie/laravel-permission
 * style, checked with `$user->can(...)`). Access is DENY BY DEFAULT: a user
 * without the permission (or no user at all) is refused, so nothing in the
 * package is reachable until the host app grants these.
 *
 * Resources: transport.<resource>.<ability> for abilities view, create, update,
 * delete, restore, force_delete. Pages: see the constants below.
 */
class TransportPermissions
{
    public const RESOURCES = ['routes', 'stoppages', 'vehicles', 'drivers'];

    public const ABILITIES = ['view', 'create', 'update', 'delete', 'restore', 'force_delete'];

    public const ASSIGN_STUDENT = 'transport.assign_student';

    public const ASSIGN_VEHICLE = 'transport.assign_vehicle';

    public const REPORTS = 'transport.reports.view';

    public const LIVE_MAP = 'transport.live_map.view';

    public const WHERE_IS_MY_BUS = 'transport.where_is_my_bus';

    public static function for(string $resource, string $ability): string
    {
        return "transport.{$resource}.{$ability}";
    }

    /** @return list<string> */
    public static function all(): array
    {
        $names = [self::ASSIGN_STUDENT, self::ASSIGN_VEHICLE, self::REPORTS, self::LIVE_MAP, self::WHERE_IS_MY_BUS];

        foreach (self::RESOURCES as $resource) {
            foreach (self::ABILITIES as $ability) {
                $names[] = self::for($resource, $ability);
            }
        }

        return $names;
    }

    /** True only for an authenticated user holding the permission. */
    public static function allows(string $permission): bool
    {
        return auth()->user()?->can($permission) === true;
    }
}
