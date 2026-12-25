<?php

namespace Classivo\Transport\Services;

use Classivo\Students\Models\Student;
use Classivo\Transport\Contracts\ResolvesTransportFare;
use Classivo\Transport\Events\TransportAssigned;
use Classivo\Transport\Exceptions\VehicleCapacityExceededException;
use Classivo\Transport\Models\StudentTransport;
use Classivo\Transport\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * TransportAssignmentService ("Assign Student Transport"). Assigns a student to a
 * route + pickup stoppage + vehicle in one transaction:
 *   - rejects the assignment when the chosen vehicle has no free seat via
 *     {@see VehicleCapacityExceededException},
 *   - deactivates any prior ACTIVE student_transports row,
 *   - creates a fresh active row at the resolved fare,
 *   - mirrors the assignment onto students.route_id / pickup_point_id / vehicle_id
 *     when the students table carries those denormalised columns, and
 *   - dispatches {@see TransportAssigned} once the transaction commits.
 *
 * Transport fees are NOT created here. The fees package listens for the event
 * (or reads {@see ResolvesTransportFare}), so Transport never depends on Fees.
 */
class TransportAssignmentService
{
    public function __construct(private readonly ?ResolvesTransportFare $fares = null) {}

    /**
     * @param  array{route_id:int, stoppage_id?:int|null, vehicle_id?:int|null, fare?:float|null, start_date?:mixed, end_date?:mixed, status?:string}  $data
     *
     * @throws VehicleCapacityExceededException
     */
    public function assign(Student $student, array $data): StudentTransport
    {
        $routeId = (int) $data['route_id'];
        $stoppageId = $data['stoppage_id'] ?? null;
        $vehicleId = $data['vehicle_id'] ?? null;
        $fare = $data['fare'] ?? null;

        // Enforce seating capacity, ignoring this student's own existing active
        // row so a re-assignment within the same vehicle is always allowed.
        // Vehicles with capacity 0 (unconfigured) are treated as unlimited.
        if ($vehicleId && ($data['status'] ?? 'active') === 'active') {
            $vehicle = Vehicle::findOrFail($vehicleId);

            if (! $vehicle->hasFreeSeat(excludeStudentId: $student->id)) {
                throw new VehicleCapacityExceededException(
                    "Vehicle {$vehicle->vehicle_number} is full ({$vehicle->capacity} seat(s) occupied)."
                );
            }
        }

        if ($fare === null || $fare === '') {
            $fare = $this->resolveFare($routeId, $stoppageId);
        }

        $retired = [];

        $transport = DB::transaction(function () use ($student, $routeId, $stoppageId, $vehicleId, $fare, $data, &$retired): StudentTransport {
            // One active assignment per student: retire any existing active rows.
            $existing = StudentTransport::query()
                ->where('student_id', $student->id)
                ->where('status', 'active');

            $retired = (clone $existing)->pluck('id')->map(fn ($id): int => (int) $id)->all();

            $existing->update(['status' => 'inactive', 'end_date' => now()->toDateString()]);

            $transport = StudentTransport::create([
                // Tenant columns are set explicitly so the assignment works even
                // when model events are muted (e.g. seeders without model events).
                'school_id' => $student->school_id,
                'branch_id' => $student->branch_id,
                'student_id' => $student->id,
                'route_id' => $routeId,
                'stoppage_id' => $stoppageId,
                'vehicle_id' => $vehicleId,
                'fare' => (float) $fare,
                'start_date' => $data['start_date'] ?? now()->toDateString(),
                'end_date' => $data['end_date'] ?? null,
                'status' => $data['status'] ?? 'active',
            ]);

            $this->mirrorOntoStudent($student, $routeId, $stoppageId, $vehicleId);

            return $transport;
        });

        if ($transport->status === 'active') {
            TransportAssigned::dispatch($transport, $retired);
        }

        return $transport;
    }

    /**
     * The monthly fare for a (route, stoppage): the route_stoppages fare when the
     * pickup stoppage is on the route, otherwise the route's default fare.
     */
    public function resolveFare(int $routeId, ?int $stoppageId): float
    {
        return ($this->fares ?? new TransportFareLookup)->fareFor($routeId, $stoppageId);
    }

    /**
     * The students package may keep denormalised route / pickup / vehicle columns
     * on the student row; keep them in step when they exist.
     */
    private function mirrorOntoStudent(Student $student, int $routeId, ?int $stoppageId, ?int $vehicleId): void
    {
        $table = $student->getTable();
        $values = [];

        foreach (['route_id' => $routeId, 'pickup_point_id' => $stoppageId, 'vehicle_id' => $vehicleId] as $column => $value) {
            if (Schema::hasColumn($table, $column)) {
                $values[$column] = $value;
            }
        }

        if ($values !== []) {
            $student->forceFill($values)->save();
        }
    }
}
