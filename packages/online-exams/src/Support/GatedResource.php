<?php

namespace Classivo\OnlineExams\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Deny-by-default authorisation for a Filament resource. The using resource names the
 * ability key (see config classivo-online-exams.abilities) in `abilityKey()`.
 */
trait GatedResource
{
    abstract protected static function abilityKey(): string;

    protected static function allowed(): bool
    {
        return Authorize::can(static::abilityKey());
    }

    public static function canViewAny(): bool
    {
        return static::allowed();
    }

    public static function canCreate(): bool
    {
        return static::allowed();
    }

    public static function canView(Model $record): bool
    {
        return static::allowed();
    }

    public static function canEdit(Model $record): bool
    {
        return static::allowed();
    }

    public static function canDelete(Model $record): bool
    {
        return static::allowed();
    }

    public static function canDeleteAny(): bool
    {
        return static::allowed();
    }

    public static function canForceDelete(Model $record): bool
    {
        return static::allowed();
    }

    public static function canForceDeleteAny(): bool
    {
        return static::allowed();
    }

    public static function canRestore(Model $record): bool
    {
        return static::allowed();
    }

    public static function canRestoreAny(): bool
    {
        return static::allowed();
    }
}
