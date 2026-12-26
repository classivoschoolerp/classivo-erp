<?php

namespace Classivo\FrontOffice\Filament\Resources;

use Classivo\Core\Filament\Concerns\AuthorizesThroughCanMethods;
use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;

/**
 * Base for the front office resources: every ability maps to a
 * `<prefix>.view|create|update|delete` permission and is denied by default.
 * Subclasses set `$permissionPrefix` (e.g. `front_office.visitors`).
 */
abstract class FrontOfficeResource extends Resource
{
    use AuthorizesThroughCanMethods;

    protected static string $permissionPrefix;

    protected static function allowed(string $ability): bool
    {
        return FrontOfficePermissions::can(static::$permissionPrefix.'.'.$ability);
    }

    public static function canViewAny(): bool
    {
        return static::allowed('view');
    }

    public static function canView(Model $record): bool
    {
        return static::allowed('view');
    }

    public static function canCreate(): bool
    {
        return static::allowed('create');
    }

    public static function canEdit(Model $record): bool
    {
        return static::allowed('update');
    }

    public static function canDelete(Model $record): bool
    {
        return static::allowed('delete');
    }

    public static function canDeleteAny(): bool
    {
        return static::allowed('delete');
    }

    public static function canForceDelete(Model $record): bool
    {
        return static::allowed('delete');
    }

    public static function canForceDeleteAny(): bool
    {
        return static::allowed('delete');
    }

    public static function canRestore(Model $record): bool
    {
        return static::allowed('delete');
    }

    public static function canRestoreAny(): bool
    {
        return static::allowed('delete');
    }
}
