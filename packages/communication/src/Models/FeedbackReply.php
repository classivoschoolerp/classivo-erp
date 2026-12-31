<?php

namespace Classivo\Communication\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One message in the reply thread under a feedback submission. */
class FeedbackReply extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const ROLES = ['admin', 'teacher', 'parent', 'student'];

    protected $fillable = ['school_id', 'branch_id', 'feedback_submission_id', 'author_id', 'author_role', 'message'];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(FeedbackSubmission::class, 'feedback_submission_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'author_id');
    }
}
