<?php

namespace Classivo\Transport\Services;

use Classivo\Transport\Contracts\ResolvesTransportFare;
use Classivo\Transport\Models\Route;
use Classivo\Transport\Models\RouteStoppage;
use Classivo\Transport\Models\StudentTransport;

/**
 * Default {@see ResolvesTransportFare}: answers from the transport tables.
 */
class TransportFareLookup implements ResolvesTransportFare
{
    public function monthlyFareForStudent(int $studentId): ?float
    {
        $row = $this->active($studentId);

        return $row === null ? null : (float) $row->fare;
    }

    public function activeAssignmentForStudent(int $studentId): ?array
    {
        $row = $this->active($studentId);

        if ($row === null) {
            return null;
        }

        return [
            'assignment_id' => $row->id,
            'student_id' => $row->student_id,
            'route_id' => $row->route_id,
            'route' => $row->route?->title,
            'stoppage_id' => $row->stoppage_id,
            'stoppage' => $row->stoppage?->name,
            'vehicle_id' => $row->vehicle_id,
            'fare' => (float) $row->fare,
        ];
    }

    public function fareFor(int $routeId, ?int $stoppageId = null): float
    {
        if ($stoppageId) {
            $pivot = RouteStoppage::query()
                ->where('route_id', $routeId)
                ->where('stoppage_id', $stoppageId)
                ->first();

            if ($pivot && (float) $pivot->fare > 0) {
                return (float) $pivot->fare;
            }
        }

        return (float) (Route::find($routeId)?->default_fare ?? 0);
    }

    private function active(int $studentId): ?StudentTransport
    {
        return StudentTransport::query()
            ->with(['route', 'stoppage'])
            ->where('student_id', $studentId)
            ->where('status', 'active')
            ->latest('id')
            ->first();
    }
}
