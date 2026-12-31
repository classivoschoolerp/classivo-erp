<?php

namespace Classivo\Communication\Filament\Concerns;

use Classivo\Communication\Support\Lang;

/**
 * Translated navigation and model labels. Each class sets `$navKey`, a key under
 * `nav` and `models` in the lang files, and optionally `$navGroup` (default
 * `communication`).
 */
trait HasCommunicationNavigation
{
    public static function getNavigationGroup(): ?string
    {
        return Lang::t('groups.'.(static::$navGroup ?? 'communication'));
    }

    public static function getNavigationLabel(): string
    {
        return Lang::t('nav.'.static::$navKey);
    }

    public static function getModelLabel(): string
    {
        return Lang::t('models.'.static::$navKey);
    }

    public static function getPluralModelLabel(): string
    {
        return Lang::t('nav.'.static::$navKey);
    }
}
