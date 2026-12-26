<?php

namespace Classivo\FrontOffice\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * VisitPurpose: a small lookup list (name, description, active flag) used by the front
 * office screens. Tenant + branch scoped, soft-deleting.
 */
class VisitPurpose extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $table = 'visit_purposes';

    protected $fillable = ['school_id', 'branch_id', 'name', 'description', 'status'];

    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }

    public function visitors(): HasMany
    {
        return $this->hasMany(Visitor::class, 'visit_purpose_id');
    }
}
