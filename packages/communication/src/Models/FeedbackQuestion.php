<?php

namespace Classivo\Communication\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeedbackQuestion extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const TYPES = ['rating', 'scale', 'choice', 'text'];

    protected $fillable = ['school_id', 'branch_id', 'feedback_campaign_id', 'label', 'type', 'options', 'sort'];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['type' => 'rating', 'sort' => 0];

    protected function casts(): array
    {
        return ['options' => 'array', 'sort' => 'integer'];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(FeedbackCampaign::class, 'feedback_campaign_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(FeedbackAnswer::class);
    }
}
