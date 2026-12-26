<?php

namespace Classivo\FrontOffice\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * PostalRecord: backs both the postal dispatch and postal receive registers through
 * a `type` discriminator. Attachment stored as a path on the configured disk.
 * Tenant + branch scoped, soft-deleting.
 */
class PostalRecord extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const TYPES = ['dispatch', 'receive'];

    protected $fillable = [
        'school_id', 'branch_id', 'type', 'reference_no', 'title', 'address', 'note', 'date', 'attachment_path',
    ];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }
}
