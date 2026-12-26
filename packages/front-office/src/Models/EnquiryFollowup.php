<?php

namespace Classivo\FrontOffice\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * EnquiryFollowup: one contact log per enquiry. Saving a row mirrors its next
 * follow-up date onto the parent enquiry. Tenant + branch scoped, soft-deleting.
 */
class EnquiryFollowup extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'school_id', 'branch_id', 'admission_enquiry_id', 'follow_up_date',
        'next_follow_up_date', 'response', 'note', 'created_by',
    ];

    protected function casts(): array
    {
        return ['follow_up_date' => 'date', 'next_follow_up_date' => 'date'];
    }

    protected static function booted(): void
    {
        static::creating(function (EnquiryFollowup $followup): void {
            if (blank($followup->created_by) && auth()->check()) {
                $followup->created_by = auth()->id();
            }
        });

        static::saved(function (EnquiryFollowup $followup): void {
            if ($followup->next_follow_up_date && $followup->enquiry) {
                $followup->enquiry->forceFill([
                    'next_follow_up_date' => $followup->next_follow_up_date,
                ])->saveQuietly();
            }
        });
    }

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(AdmissionEnquiry::class, 'admission_enquiry_id');
    }
}
