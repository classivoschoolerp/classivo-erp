<?php

namespace Classivo\Transport\Services;

use Classivo\Transport\Contracts\GpsProvider;
use Classivo\Transport\Models\Vehicle;
use Classivo\Transport\Models\VehiclePosition;
use Classivo\Transport\Support\GpsPosition;

/**
 * Default provider: the newest row in vehicle_positions, written by the HTTP
 * ingest endpoint.
 */
class DatabaseGpsProvider implements GpsProvider
{
    public function latest(Vehicle $vehicle): ?GpsPosition
    {
        $row = VehiclePosition::query()
            ->where('vehicle_id', $vehicle->id)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();

        if ($row === null) {
            return null;
        }

        return new GpsPosition(
            latitude: $row->latitude,
            longitude: $row->longitude,
            recordedAt: $row->recorded_at,
            speedKmph: $row->speed_kmph,
            heading: $row->heading,
        );
    }
}
