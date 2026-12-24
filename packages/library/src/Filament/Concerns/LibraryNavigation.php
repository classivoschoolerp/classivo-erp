<?php

namespace Classivo\Library\Filament\Concerns;

/**
 * Translated navigation and model labels for the library resources and pages.
 * Each class sets `$navKey` (a key under `nav` and `models` in the lang files).
 */
trait LibraryNavigation
{
    public static function getNavigationGroup(): ?string
    {
        return __('classivo-library::library.nav_group');
    }

    public static function getNavigationLabel(): string
    {
        return __('classivo-library::library.nav.'.static::$navKey);
    }

    public static function getModelLabel(): string
    {
        return __('classivo-library::library.models.'.static::$navKey);
    }

    public static function getPluralModelLabel(): string
    {
        return __('classivo-library::library.nav.'.static::$navKey);
    }
}
