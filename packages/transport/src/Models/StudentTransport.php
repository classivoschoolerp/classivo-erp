<?php

namespace Classivo\Transport\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Students\Models\Student;
use Classivo\Transport\Services\TransportAssignmentService;
use Classivo\Transport\Support\TransportDrivers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * StudentTransport . One active row per student
 * linking them to a route + pickup stoppage + vehicle at an agreed fare. Written by
 * {@see TransportAssignmentService}, which also mirrors the assignment
 * onto students.route_id / pickup_point_id / vehicle_id. Tenant + branch scoped,
 * soft-deleting.
 */
class StudentTransport extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ];

    protected $fillable = [
        'school_id',
        'branch_id',
        'student_id',
        'route_id',
        'stoppage_id',
        'vehicle_id',
        'fare',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'fare' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function stoppage(): BelongsTo
    {
        return $this->belongsTo(Stoppage::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * The driver in force for this assignment — the per-route driver from
     * `route_vehicles` when the route names one for this vehicle, else the
     * vehicle's own. {@see TransportDrivers} documents the precedence, and is
     * the ONLY place it lives so the panel and the app cannot disagree.
     *
     * Memoised: the profile screen renders the driver's name and phone as two
     * separate entries, and both come off one lookup.
     */
    public function assignedDriver(): ?Driver
    {
        if (! $this->driverResolved) {
            $this->resolvedDriver = TransportDrivers::forAssignment($this);
            $this->driverResolved = true;
        }

        return $this->resolvedDriver;
    }

    /** Memo for {@see self::assignedDriver()} — not an attribute. */
    private ?Driver $resolvedDriver = null;

    private bool $driverResolved = false;
}
