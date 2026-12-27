<?php

namespace Classivo\Hostel\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * RoomType: AC / Non-AC / Single / Dormitory with a base cost per bed.
 * Tenant + branch scoped, soft-deleting.
 */
class RoomType extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $fillable = ['school_id', 'branch_id', 'name', 'cost', 'description', 'status'];

    protected function casts(): array
    {
        return ['cost' => 'decimal:2', 'status' => 'boolean'];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(HostelRoom::class);
    }
}
