<?php

namespace Classivo\Communication\Models;

use Classivo\Communication\Services\CommunicationService;
use Classivo\Communication\Services\FeedbackNotifier;
use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToSession;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Core\Models\ClassSection;
use Classivo\Hr\Models\Staff;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One piece of feedback: an answer to a campaign, or a free message about a
 * teacher / class / the school. Has a status workflow and a reply thread.
 */
class FeedbackSubmission extends Model
{
    use BelongsToBranch, BelongsToSession, BelongsToTenant, SoftDeletes;

    public const STATUSES = ['open', 'in_progress', 'resolved'];

    public const STATUS_COLORS = ['open' => 'danger', 'in_progress' => 'warning', 'resolved' => 'success'];

    public const SUBMITTER_TYPES = ['parent', 'student', 'staff', 'anonymous'];

    public const SUBJECT_TYPES = ['teacher', 'class', 'school'];

    public const CATEGORIES = ['academic', 'behavioural', 'administrative', 'facility'];

    protected $fillable = [
        'school_id', 'branch_id', 'session_id', 'feedback_campaign_id', 'submitter_type', 'submitter_id',
        'submitted_by', 'subject_type', 'subject_id', 'category', 'is_anonymous', 'overall_rating', 'message',
        'status', 'resolved_by', 'resolved_at',
    ];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['submitter_type' => 'parent', 'subject_type' => 'school', 'is_anonymous' => false, 'status' => 'open'];

    protected function casts(): array
    {
        return ['is_anonymous' => 'boolean', 'overall_rating' => 'integer', 'resolved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Notify the subject teacher and admins about new feedback. Suppressed
        // during console seeding so bulk seeders do not flood the log.
        static::created(function (FeedbackSubmission $submission): void {
            if (CommunicationService::autoTriggersEnabled()) {
                app(FeedbackNotifier::class)->newSubmission($submission);
            }
        });
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(FeedbackCampaign::class, 'feedback_campaign_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(FeedbackAnswer::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(FeedbackReply::class)->orderBy('created_at');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'submitted_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'resolved_by');
    }

    public function subjectStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'subject_id');
    }

    public function subjectClassSection(): BelongsTo
    {
        return $this->belongsTo(ClassSection::class, 'subject_id');
    }

    /** Anonymous feedback never reveals the submitter. */
    public function submitterName(): string
    {
        if ($this->is_anonymous || $this->submitter_type === 'anonymous') {
            return __('classivo-communication::communication.feedback.anonymous');
        }

        return $this->submitter?->name ?? __('classivo-communication::communication.feedback.submitter.'.$this->submitter_type);
    }

    public function subjectLabel(): string
    {
        return match ($this->subject_type) {
            'teacher' => $this->subjectStaff?->full_name ?? __('classivo-communication::communication.feedback.subject.teacher'),
            'class' => $this->subjectClassSection?->name ?? __('classivo-communication::communication.feedback.subject.class'),
            default => __('classivo-communication::communication.feedback.subject.school'),
        };
    }

    /** Post a reply; an `open` submission moves to `in_progress` and the submitter is notified. */
    public function reply(?int $authorId, string $message, string $authorRole = 'admin'): FeedbackReply
    {
        $reply = $this->replies()->create([
            'school_id' => $this->school_id,
            'branch_id' => $this->branch_id,
            'author_id' => $authorId,
            'author_role' => $authorRole,
            'message' => $message,
        ]);

        $this->markInProgress();

        if (CommunicationService::autoTriggersEnabled()) {
            app(FeedbackNotifier::class)->replyPosted($this, $reply);
        }

        return $reply;
    }

    public function markInProgress(): self
    {
        if ($this->status === 'open') {
            $this->status = 'in_progress';
            $this->save();
        }

        return $this;
    }

    public function resolve(?int $resolvedBy = null): self
    {
        $this->status = 'resolved';
        $this->resolved_by = $resolvedBy;
        $this->resolved_at = now();
        $this->save();

        if (CommunicationService::autoTriggersEnabled()) {
            app(FeedbackNotifier::class)->resolved($this);
        }

        return $this;
    }
}
