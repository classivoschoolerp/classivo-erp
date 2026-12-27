<?php

namespace Classivo\Hostel\Filament\Concerns;

/**
 * Translated navigation and model labels. Each class sets `$navKey`, a key under
 * `nav` and `models` in lang/{en,hi}/hostel.php.
 */
trait HostelNavigation
{
    public static function getNavigationGroup(): ?string
    {
        return __('classivo-hostel::hostel.nav_group');
    }

    public static function getNavigationLabel(): string
    {
        return __('classivo-hostel::hostel.nav.'.static::$navKey);
    }

    public static function getModelLabel(): string
    {
        return __('classivo-hostel::hostel.models.'.static::$navKey);
    }

    public static function getPluralModelLabel(): string
    {
        return __('classivo-hostel::hostel.nav.'.static::$navKey);
    }
}
