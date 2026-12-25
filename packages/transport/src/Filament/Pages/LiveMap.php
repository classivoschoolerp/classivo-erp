<?php

namespace Classivo\Transport\Filament\Pages;

use BackedEnum;
use Classivo\Transport\Contracts\GpsProvider;
use Classivo\Transport\Filament\Concerns\HasTransportNavigation;
use Classivo\Transport\Models\Vehicle;
use Classivo\Transport\Support\GpsPosition;
use Classivo\Transport\Support\TransportPermissions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Live map of the fleet: Leaflet + OpenStreetMap tiles (no keys), positions from
 * the bound GpsProvider, refreshed by polling. Also lists each vehicle's last-seen
 * status.
 */
class LiveMap extends Page
{
    use HasTransportNavigation;

    protected static string $navKey = 'live_map';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 8;

    protected string $view = 'transport::pages.live-map';

    public static function canAccess(): bool
    {
        return TransportPermissions::allows(TransportPermissions::LIVE_MAP);
    }

    public function getTitle(): string
    {
        return __('transport::transport.nav.live_map');
    }

    /**
     * One row per active vehicle with its last-seen status.
     *
     * @return list<array<string, mixed>>
     */
    public function vehicleRows(): array
    {
        $gps = app(GpsProvider::class);

        return Vehicle::query()->with('driver')->where('status', true)->orderBy('vehicle_number')->get()
            ->map(function (Vehicle $v) use ($gps): array {
                $position = $gps->latest($v);

                return [
                    'id' => $v->id,
                    'vehicle' => $v->vehicle_number,
                    'driver' => $v->driver?->name ?? '—',
                    'status' => $position?->status() ?? 'unknown',
                    'last_seen' => $position?->recordedAt->diffForHumans(),
                    'speed' => $position?->speedKmph,
                    'position' => $position,
                ];
            })
            ->all();
    }

    /**
     * Marker payload for the map.
     *
     * @return list<array<string, mixed>>
     */
    public function mapPositions(): array
    {
        return collect($this->vehicleRows())
            ->filter(fn (array $r): bool => $r['position'] instanceof GpsPosition)
            ->map(fn (array $r): array => ['label' => $r['vehicle']] + $r['position']->toArray())
            ->values()
            ->all();
    }

    /** Called by wire:poll: push fresh positions to the map without re-rendering it. */
    public function refresh(): void
    {
        $this->dispatch('transport-positions', positions: $this->mapPositions());
    }
}
