<?php

namespace Classivo\Communication\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToSession;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Core\Models\ClassSection;
use Classivo\Hr\Models\Staff;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A structured feedback survey (or an open feedback box) for parents, students or staff. */
class FeedbackCampaign extends Model
{
    use BelongsToBranch, BelongsToSession, BelongsToTenant, SoftDeletes;

    public const TYPES = ['survey', 'open'];

    public const AUDIENCES = ['parents', 'students', 'staff', 'all', 'class'];

    public const STATUSES = ['draft', 'open', 'closed'];

    public const STATUS_COLORS = ['draft' => 'gray', 'open' => 'success', 'closed' => 'warning'];

    protected $fillable = [
        'school_id', 'branch_id', 'session_id', 'title', 'description', 'type', 'audience',
        'class_section_id', 'teacher_id', 'allow_anonymous', 'starts_at', 'ends_at', 'status',
    ];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['type' => 'survey', 'audience' => 'parents', 'allow_anonymous' => false, 'status' => 'draft'];

    protected function casts(): array
    {
        return ['allow_anonymous' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(FeedbackQuestion::class)->orderBy('sort');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FeedbackSubmission::class);
    }

    public function classSection(): BelongsTo
    {
        return $this->belongsTo(ClassSection::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'teacher_id');
    }

    /** Open, and inside its optional starts_at / ends_at window. */
    public function isAcceptingResponses(): bool
    {
        if ($this->status !== 'open') {
            return false;
        }

        $now = now();

        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }

        return ! ($this->ends_at && $now->gt($this->ends_at));
    }
}
