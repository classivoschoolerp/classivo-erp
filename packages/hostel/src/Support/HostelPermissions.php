<?php

namespace Classivo\Hostel\Support;

/**
 * Permission names used by the hostel UI. Plain Laravel ability strings, so they work
 * with spatie/laravel-permission (see HostelPermissionSeeder) or your own Gate.
 * Deny by default: a user without the permission cannot see or use the screen.
 *
 * Without spatie/laravel-permission the provider defines each ability as "user has a
 * truthy is_admin attribute" (config `classivo-hostel.define_gates`).
 */
class HostelPermissions
{
    /** Resource key => permission prefix. Each gets view / create / update / delete. */
    public const RESOURCES = [
        'hostels' => 'hostel.hostels',
        'room_types' => 'hostel.room_types',
        'rooms' => 'hostel.rooms',
        'allocations' => 'hostel.allocations',
    ];

    /** Allocate a student to a bed (needs allocations.create as well as the screen). */
    public const ALLOCATE = 'hostel.allocate';

    public const VACATE = 'hostel.vacate';

    public const REPORTS_VIEW = 'hostel.reports.view';

    /** @return list<string> */
    public static function all(): array
    {
        $names = [];

        foreach (self::RESOURCES as $prefix) {
            foreach (['view', 'create', 'update', 'delete'] as $ability) {
                $names[] = $prefix.'.'.$ability;
            }
        }

        return array_merge($names, [self::ALLOCATE, self::VACATE, self::REPORTS_VIEW]);
    }

    public static function can(string $permission): bool
    {
        return (bool) auth()->user()?->can($permission);
    }

    public static function authorize(string $permission): void
    {
        abort_unless(static::can($permission), 403);
    }
}
