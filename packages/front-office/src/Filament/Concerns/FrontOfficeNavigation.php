<?php

namespace Classivo\FrontOffice\Filament\Concerns;

/**
 * Translated navigation and model labels. Each class sets `$navKey`, a key under
 * `nav` and `models` in lang/{en,hi}/front-office.php.
 */
trait FrontOfficeNavigation
{
    public static function getNavigationGroup(): ?string
    {
        return __('classivo-front-office::front-office.nav_group');
    }

    public static function getNavigationLabel(): string
    {
        return __('classivo-front-office::front-office.nav.'.static::$navKey);
    }

    public static function getModelLabel(): string
    {
        return __('classivo-front-office::front-office.models.'.static::$navKey);
    }

    public static function getPluralModelLabel(): string
    {
        return __('classivo-front-office::front-office.nav.'.static::$navKey);
    }
}
