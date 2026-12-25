<?php

namespace Classivo\Transport\Services;

use Classivo\Transport\Contracts\GpsProvider;
use Classivo\Transport\Models\StudentTransport;

/**
 * "Where is my bus" data for ONE student: only the vehicle assigned to that
 * student and the stops of the student's own route. Nothing about other
 * vehicles or routes is returned.
 */
class ChildBusLocator
{
    public function __construct(private readonly GpsProvider $gps) {}

    /**
     * @return array{route: string, vehicle: ?string, pickup: ?string, stops: list<array<string, mixed>>, position: ?array<string, mixed>}|null
     */
    public function forStudent(int $studentId): ?array
    {
        $assignment = StudentTransport::query()
            ->with(['route', 'stoppage', 'vehicle'])
            ->where('student_id', $studentId)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        if ($assignment === null || $assignment->route === null) {
            return null;
        }

        $stops = $assignment->route->routeStoppages()->with('stoppage')->get()
            ->filter(fn ($rs): bool => $rs->stoppage && $rs->stoppage->latitude !== null && $rs->stoppage->longitude !== null)
            ->map(fn ($rs): array => [
                'name' => $rs->stoppage->name,
                'lat' => (float) $rs->stoppage->latitude,
                'lng' => (float) $rs->stoppage->longitude,
                'pickup_time' => $rs->pickup_time,
                'mine' => $rs->stoppage_id === $assignment->stoppage_id,
            ])
            ->values()
            ->all();

        $position = $assignment->vehicle ? $this->gps->latest($assignment->vehicle) : null;

        return [
            'route' => $assignment->route->title,
            'vehicle' => $assignment->vehicle?->vehicle_number,
            'pickup' => $assignment->stoppage?->name,
            'stops' => $stops,
            'position' => $position?->toArray(),
        ];
    }
}
