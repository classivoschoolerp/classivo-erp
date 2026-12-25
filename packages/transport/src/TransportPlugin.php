<?php

namespace Classivo\Transport;

use Classivo\Transport\Filament\Pages\AssignStudentTransport;
use Classivo\Transport\Filament\Pages\AssignVehicleToRoute;
use Classivo\Transport\Filament\Pages\LiveMap;
use Classivo\Transport\Filament\Pages\TransportReports;
use Classivo\Transport\Filament\Resources\Drivers\DriverResource;
use Classivo\Transport\Filament\Resources\Routes\RouteResource;
use Classivo\Transport\Filament\Resources\Stoppages\StoppageResource;
use Classivo\Transport\Filament\Resources\Vehicles\VehicleResource;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;

/**
 * Registers the transport resources and pages on a Filament panel:
 *   ->plugin(\Classivo\Transport\TransportPlugin::make())
 */
class TransportPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'classivo-transport';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([
                RouteResource::class,
                StoppageResource::class,
                VehicleResource::class,
                DriverResource::class,
            ])
            ->pages([
                AssignStudentTransport::class,
                AssignVehicleToRoute::class,
                TransportReports::class,
                LiveMap::class,
            ]);
    }

    public function boot(Panel $panel): void
    {
        FilamentView::registerRenderHook(PanelsRenderHook::HEAD_END, fn (): View => view('transport::partials.map-script'));
    }
}
