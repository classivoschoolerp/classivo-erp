<?php

namespace Classivo\FrontOffice\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * EnquirySource: a small lookup list (name, description, active flag) used by the front
 * office screens. Tenant + branch scoped, soft-deleting.
 */
class EnquirySource extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $table = 'enquiry_sources';

    protected $fillable = ['school_id', 'branch_id', 'name', 'description', 'status'];

    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(AdmissionEnquiry::class, 'source_id');
    }
}
