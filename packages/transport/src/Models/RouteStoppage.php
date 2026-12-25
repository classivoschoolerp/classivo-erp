<?php

namespace Classivo\Transport\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * RouteStoppage — a first-class route ↔ stoppage pivot row carrying the
 * per-route pickup/drop time, boarding sequence and the monthly fare that drives the
 * transport fee. Tenant + branch scoped, soft-deleting.
 */
class RouteStoppage extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'school_id',
        'branch_id',
        'route_id',
        'stoppage_id',
        'pickup_time',
        'drop_time',
        'fare',
        'sequence',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'fare' => 'decimal:2',
            'sequence' => 'integer',
            'status' => 'boolean',
        ];
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function stoppage(): BelongsTo
    {
        return $this->belongsTo(Stoppage::class);
    }
}
