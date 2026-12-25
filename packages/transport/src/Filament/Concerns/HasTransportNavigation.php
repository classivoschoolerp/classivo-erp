<?php

namespace Classivo\Transport\Filament\Concerns;

/**
 * Puts a resource or page in the translated "Transport" navigation group and
 * takes its label from lang/*\/transport.php (nav.<navKey>).
 */
trait HasTransportNavigation
{
    public static function getNavigationGroup(): ?string
    {
        return __('transport::transport.nav.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('transport::transport.nav.'.static::$navKey);
    }
}
