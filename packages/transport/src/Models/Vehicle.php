<?php

namespace Classivo\Transport\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Vehicle. A bus/van/car with seating capacity, a primary driver and the
 * document-expiry dates that power the "expiring within N days" alert. Photo is stored as a file path.
 * Tenant + branch scoped, soft-deleting.
 */
class Vehicle extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const TYPES = [
        'bus' => 'Bus',
        'van' => 'Van',
        'car' => 'Car',
    ];

    /** Document date columns checked by the expiry alert. */
    public const DOCUMENT_DATES = [
        'insurance_expiry' => 'Insurance',
        'pollution_expiry' => 'Pollution',
        'fitness_expiry' => 'Fitness',
    ];

    protected $fillable = [
        'school_id',
        'branch_id',
        'driver_id',
        'vehicle_number',
        'model',
        'made_year',
        'type',
        'capacity',
        'registration_number',
        'chassis_no',
        'engine_no',
        'insurance_number',
        'insurance_expiry',
        'pollution_expiry',
        'fitness_expiry',
        'permit_details',
        'gps_device_id',
        'note',
        'photo_path',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'made_year' => 'integer',
            'capacity' => 'integer',
            'insurance_expiry' => 'date',
            'pollution_expiry' => 'date',
            'fitness_expiry' => 'date',
            'status' => 'boolean',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function routes(): BelongsToMany
    {
        return $this->belongsToMany(Route::class, 'route_vehicles')
            ->withPivot(['driver_id', 'shift', 'status'])
            ->withTimestamps();
    }

    public function routeVehicles(): HasMany
    {
        return $this->hasMany(RouteVehicle::class);
    }

    public function studentTransports(): HasMany
    {
        return $this->hasMany(StudentTransport::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(VehiclePosition::class)->orderByDesc('recorded_at');
    }

    /**
     * Create a new device token for GPS pushes and store only its hash. The
     * plain token is returned ONCE; issuing a new one revokes the old.
     */
    public function issueGpsToken(): string
    {
        $token = Str::random(48);

        $this->forceFill(['gps_token_hash' => self::hashGpsToken($token)])->save();

        return $token;
    }

    public function revokeGpsToken(): void
    {
        $this->forceFill(['gps_token_hash' => null])->save();
    }

    public static function hashGpsToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /** Resolve a vehicle from a device token, ignoring tenancy (the device is unauthenticated otherwise). */
    public static function findByGpsToken(string $token): ?self
    {
        if ($token === '') {
            return null;
        }

        return static::withoutGlobalScopes()->where('gps_token_hash', self::hashGpsToken($token))->first();
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(VehicleMaintenance::class)->orderByDesc('date');
    }

    /**
     * Number of seats taken by ACTIVE student-transport assignments. An optional
     * $excludeStudentId lets a re-assignment of the same student ignore their
     * existing row when checking capacity.
     */
    public function occupiedSeats(?int $excludeStudentId = null): int
    {
        return (int) $this->studentTransports()
            ->where('status', 'active')
            ->when($excludeStudentId, fn ($q) => $q->where('student_id', '!=', $excludeStudentId))
            ->count();
    }

    public function availableSeats(?int $excludeStudentId = null): int
    {
        return max(0, (int) $this->capacity - $this->occupiedSeats($excludeStudentId));
    }

    /**
     * Whether the vehicle can take one more student. A capacity of 0 (the column
     * default) means "capacity not configured" and is treated as unlimited so
     * legacy vehicles keep working.
     */
    public function hasFreeSeat(?int $excludeStudentId = null): bool
    {
        if ((int) $this->capacity <= 0) {
            return true;
        }

        return $this->availableSeats($excludeStudentId) > 0;
    }

    /**
     * The earliest of this vehicle's document-expiry dates that falls within the given
     * window (default 30 days) — null when no document expires that soon. Used by the
     * transport document-expiry alert.
     */
    public function nextExpiringDocument(?int $withinDays = null): ?array
    {
        $withinDays ??= (int) config('transport.expiry_alert_days', 30);
        $threshold = now()->addDays($withinDays)->endOfDay();
        $soonest = null;

        foreach (self::DOCUMENT_DATES as $column => $label) {
            $date = $this->getAttribute($column);

            if ($date && $date->lte($threshold)) {
                if ($soonest === null || $date->lt($soonest['date'])) {
                    $soonest = ['label' => __('transport::transport.doc_labels.'.$column), 'column' => $column, 'date' => $date];
                }
            }
        }

        return $soonest;
    }

    /** Scope: vehicles with any document expiring within $days days (or already expired). */
    public function scopeDocumentsExpiringWithin(Builder $query, ?int $days = null): Builder
    {
        $days ??= (int) config('transport.expiry_alert_days', 30);
        $threshold = now()->addDays($days)->endOfDay();

        return $query->where(function (Builder $q) use ($threshold): void {
            foreach (array_keys(self::DOCUMENT_DATES) as $column) {
                $q->orWhere(fn (Builder $inner) => $inner->whereNotNull($column)->whereDate($column, '<=', $threshold));
            }
        });
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk(config('transport.disk'))->url($this->photo_path) : null;
    }
}
