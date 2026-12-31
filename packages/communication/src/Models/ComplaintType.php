<?php

namespace Classivo\Communication\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ComplaintType extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $fillable = ['school_id', 'branch_id', 'name', 'description', 'status'];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['status' => true];

    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }
}
