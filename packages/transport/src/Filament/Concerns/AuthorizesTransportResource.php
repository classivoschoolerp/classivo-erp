<?php

namespace Classivo\Transport\Filament\Concerns;

use Classivo\Transport\Support\TransportPermissions as P;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Deny-by-default authorization for a transport resource. The resource sets
 * `$permissionKey` (routes, stoppages, vehicles, drivers). Every Filament
 * authorization question (canViewAny, canCreate, authorizeEdit, table actions,
 * page access ...) funnels through getAuthorizationResponse(), which maps the
 * action onto transport.<key>.<ability>. Unknown actions are denied.
 */
trait AuthorizesTransportResource
{
    public static function getAuthorizationResponse(string $action, ?Model $record = null): Response
    {
        $ability = match ($action) {
            'viewAny', 'view' => 'view',
            'create', 'replicate' => 'create',
            'update' => 'update',
            'delete', 'deleteAny' => 'delete',
            'restore', 'restoreAny' => 'restore',
            'forceDelete', 'forceDeleteAny' => 'force_delete',
            default => null,
        };

        if ($ability !== null && P::allows(P::for(static::$permissionKey, $ability))) {
            return Response::allow();
        }

        return Response::deny();
    }
}
