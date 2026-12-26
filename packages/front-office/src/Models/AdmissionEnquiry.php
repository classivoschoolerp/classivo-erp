<?php

namespace Classivo\FrontOffice\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Core\Models\SchoolClass;
use Classivo\FrontOffice\Support\FrontOffice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * AdmissionEnquiry: a prospective-admission lead with its source/reference, the class
 * sought, an assigned staff owner and a lifecycle status. Follow-ups live in
 * {@see EnquiryFollowup}. Tenant + branch scoped, soft-deleting.
 *
 * `converted_student_id` is the fact (the student this lead produced); `status = won`
 * is a counsellor's opinion. Use {@see isConverted()} to ask whether a lead was admitted.
 */
class AdmissionEnquiry extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const STATUSES = ['active', 'won', 'lost', 'passive', 'dead'];

    public const STATUS_COLORS = [
        'active' => 'info',
        'won' => 'success',
        'lost' => 'danger',
        'passive' => 'warning',
        'dead' => 'gray',
    ];

    protected $fillable = [
        'school_id', 'branch_id', 'enquiry_no', 'name', 'phone', 'email', 'address', 'description',
        'enquiry_date', 'next_follow_up_date', 'class_id', 'number_of_children', 'source_id',
        'reference_id', 'assigned_to', 'status', 'converted_student_id', 'note', 'attachment_path',
    ];

    protected function casts(): array
    {
        return [
            'enquiry_date' => 'date',
            'next_follow_up_date' => 'date',
            'number_of_children' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AdmissionEnquiry $enquiry): void {
            if (blank($enquiry->enquiry_no)) {
                $enquiry->enquiry_no = static::nextEnquiryNo();
            }
        });
    }

    /** FO-ENQ-0001 style number; soft-deleted rows are counted so numbers are never reused. */
    public static function nextEnquiryNo(): string
    {
        $seq = (int) static::withTrashed()->withoutGlobalScopes()->max('id') + 1;

        return 'FO-ENQ-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /** Open enquiries whose next follow-up is on or before today. */
    public function scopeOverdueFollowUp(Builder $query): Builder
    {
        return $query
            ->whereNotNull('next_follow_up_date')
            ->whereDate('next_follow_up_date', '<=', FrontOffice::today())
            ->whereIn('status', ['active', 'passive']);
    }

    public function isOverdue(): bool
    {
        return $this->next_follow_up_date !== null
            && $this->next_follow_up_date->toDateString() < FrontOffice::today()
            && in_array($this->status, ['active', 'passive'], true);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(EnquirySource::class, 'source_id');
    }

    public function reference(): BelongsTo
    {
        return $this->belongsTo(EnquiryReference::class, 'reference_id');
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(FrontOffice::staffModel(), 'assigned_to');
    }

    public function convertedStudent(): BelongsTo
    {
        return $this->belongsTo(FrontOffice::studentModel(), 'converted_student_id');
    }

    public function isConverted(): bool
    {
        return $this->converted_student_id !== null;
    }

    public function followups(): HasMany
    {
        return $this->hasMany(EnquiryFollowup::class)->latest('follow_up_date');
    }
}
