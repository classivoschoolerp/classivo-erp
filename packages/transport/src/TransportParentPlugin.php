<?php

namespace Classivo\Transport;

use Classivo\Transport\Filament\Pages\WhereIsMyBus;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;

/**
 * Parent/guardian panel plugin: only the "Where is my bus" page.
 *   ->plugin(\Classivo\Transport\TransportParentPlugin::make())
 */
class TransportParentPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'classivo-transport-parent';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([WhereIsMyBus::class]);
    }

    public function boot(Panel $panel): void
    {
        FilamentView::registerRenderHook(PanelsRenderHook::HEAD_END, fn (): View => view('transport::partials.map-script'));
    }
}
