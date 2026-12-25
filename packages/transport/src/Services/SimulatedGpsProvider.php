<?php

namespace Classivo\Transport\Services;

use Classivo\Transport\Contracts\GpsProvider;
use Classivo\Transport\Models\RouteVehicle;
use Classivo\Transport\Models\Vehicle;
use Classivo\Transport\Support\GpsPosition;
use Classivo\Transport\Support\TransportLiveSimulator;

/**
 * Demo provider: moves the vehicle along the stoppages (with coordinates) of the
 * first route it serves, using the ported TransportLiveSimulator. Positions are
 * flagged simulated. Enable with transport.gps.provider = 'simulated'.
 */
class SimulatedGpsProvider implements GpsProvider
{
    public function latest(Vehicle $vehicle): ?GpsPosition
    {
        $mapping = RouteVehicle::query()->where('vehicle_id', $vehicle->id)->where('status', true)->orderBy('id')->first();
        $route = $mapping?->route;

        if ($route === null) {
            return null;
        }

        $stops = $route->routeStoppages()->with('stoppage')->get()
            ->map(fn ($rs): ?array => $rs->stoppage && $rs->stoppage->latitude !== null && $rs->stoppage->longitude !== null
                ? ['name' => $rs->stoppage->name, 'lat' => (float) $rs->stoppage->latitude, 'lng' => (float) $rs->stoppage->longitude]
                : null)
            ->filter()
            ->values()
            ->all();

        if ($stops === []) {
            return null;
        }

        $feed = TransportLiveSimulator::simulate($stops);

        return new GpsPosition(
            latitude: (float) $feed['lat'],
            longitude: (float) $feed['lng'],
            recordedAt: now(),
            speedKmph: (float) $feed['speed_kmph'],
            heading: (float) $feed['heading'],
            simulated: true,
        );
    }
}
