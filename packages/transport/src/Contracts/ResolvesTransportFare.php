<?php

namespace Classivo\Transport\Contracts;

use Classivo\Transport\Events\TransportAssigned;

/**
 * Read-only contract a fees package can consume to learn what transport a
 * student currently pays for. Bound in the container by the transport service
 * provider; resolve it with app(ResolvesTransportFare::class).
 *
 * Transport never calls into fees. Fees either listens for
 * {@see TransportAssigned} or pulls from this contract
 * when it generates invoices.
 */
interface ResolvesTransportFare
{
    /**
     * The monthly transport fare the student currently pays, or null when the
     * student has no ACTIVE transport assignment.
     */
    public function monthlyFareForStudent(int $studentId): ?float;

    /**
     * The student's active assignment as a plain array
     * (assignment_id, student_id, route_id, route, stoppage_id, stoppage, vehicle_id, fare),
     * or null when none.
     *
     * @return array<string, mixed>|null
     */
    public function activeAssignmentForStudent(int $studentId): ?array;

    /**
     * The fare for a (route, stoppage): the route_stoppages fare when the
     * stoppage is on the route and has one, else the route's default fare.
     */
    public function fareFor(int $routeId, ?int $stoppageId = null): float;
}
