<?php

namespace Classivo\Communication\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One person's response to one {@see Diary} entry. `read_at` is passive (it
 * appeared on their screen), `acknowledged_at` is deliberate (they tapped it).
 */
class DiaryAcknowledgement extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $table = 'diary_acknowledgements';

    protected $fillable = [
        'school_id', 'branch_id', 'diary_id', 'user_id', 'student_id', 'read_at', 'acknowledged_at', 'parent_remark',
    ];

    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'acknowledged_at' => 'datetime'];
    }

    public function diary(): BelongsTo
    {
        return $this->belongsTo(Diary::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'));
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function isAcknowledged(): bool
    {
        return $this->acknowledged_at !== null;
    }

    /**
     * Mark it acknowledged. Idempotent: a retry keeps the first timestamp. A
     * remark sent on a later call is still recorded, and `read_at` is back-filled
     * when the acknowledgement arrives without a prior open.
     */
    public function acknowledge(?string $remark = null): self
    {
        $this->read_at ??= now();

        if ($this->acknowledged_at === null) {
            $this->acknowledged_at = now();
        }

        if ($remark !== null && $remark !== '') {
            $this->parent_remark = $remark;
        }

        $this->save();

        return $this;
    }
}
