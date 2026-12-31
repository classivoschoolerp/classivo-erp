<?php

namespace Classivo\Communication\Filament\Resources;

use Classivo\Communication\Filament\Concerns\HasCommunicationNavigation;
use Classivo\Communication\Support\CommunicationPermissions;
use Classivo\Communication\Support\Lang;
use Filament\Resources\Resource;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Base for the communication resources. Filament authorises through model
 * policies; these resources ship none, so every Filament ability (viewAny, view,
 * create, update, delete, ...) is mapped here to a plain
 * `<prefix>.view|create|update|delete` permission and is DENIED BY DEFAULT.
 *
 * Because the mapping is done in getAuthorizationResponse(), it also governs
 * Filament's built-in Create / Edit / Delete / Restore actions and bulk actions,
 * not just the canX() helpers.
 *
 * Subclasses set `$permissionPrefix` and `$navKey`, and override permissionFor()
 * when an ability maps to something else (or to nothing).
 */
abstract class CommunicationResource extends Resource
{
    use HasCommunicationNavigation;

    protected static string $permissionPrefix;

    protected static string $navKey;

    protected static ?string $navGroup = null;

    /** The permission an ability needs, or null when nobody may do it. */
    protected static function permissionFor(string $action): ?string
    {
        return match ($action) {
            'viewAny', 'view' => static::$permissionPrefix.'.view',
            'create', 'replicate' => static::$permissionPrefix.'.create',
            'update', 'reorder' => static::$permissionPrefix.'.update',
            'delete', 'deleteAny', 'forceDelete', 'forceDeleteAny', 'restore', 'restoreAny' => static::$permissionPrefix.'.delete',
            default => null,
        };
    }

    public static function getAuthorizationResponse(string $action, ?Model $record = null): Response
    {
        $permission = static::permissionFor($action);

        return $permission !== null && CommunicationPermissions::can($permission)
            ? Response::allow()
            : Response::deny(Lang::t('errors.forbidden'));
    }

    /** Whether the user holds `<prefix>.<ability>`; for custom actions on the resource. */
    protected static function allowed(string $ability): bool
    {
        return CommunicationPermissions::can(static::$permissionPrefix.'.'.$ability);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
