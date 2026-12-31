<?php

namespace Classivo\Communication\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskChecklistItem extends Model
{
    use BelongsToBranch, BelongsToTenant;

    protected $fillable = ['school_id', 'branch_id', 'task_id', 'label', 'done', 'sort'];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['done' => false, 'sort' => 0];

    protected function casts(): array
    {
        return ['done' => 'boolean'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
