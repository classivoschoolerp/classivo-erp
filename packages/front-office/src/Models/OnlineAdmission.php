<?php

namespace Classivo\FrontOffice\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Core\Models\SchoolClass;
use Classivo\FrontOffice\Support\FrontOffice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * OnlineAdmission: an application captured by the public admission form. It carries
 * applicant and guardian details, the class applied for, a payment status and a
 * lifecycle (pending -> under_review -> approved / rejected -> enrolled). `application_no`
 * is the public tracking number; `converted_student_id` links the student created on
 * conversion. Tenant + branch scoped, soft-deleting.
 */
class OnlineAdmission extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const STATUSES = ['pending', 'under_review', 'approved', 'rejected', 'enrolled'];

    public const STATUS_COLORS = [
        'pending' => 'warning',
        'under_review' => 'info',
        'approved' => 'success',
        'rejected' => 'danger',
        'enrolled' => 'success',
    ];

    public const PAYMENT_STATUSES = ['unpaid', 'paid'];

    protected $fillable = [
        'school_id', 'branch_id', 'application_no', 'first_name', 'last_name', 'gender',
        'date_of_birth', 'email', 'phone', 'class_id', 'guardian_name', 'guardian_phone',
        'address', 'previous_school', 'source', 'status', 'payment_status', 'application_fee',
        'payment_reference', 'paid_at', 'note', 'rejected_reason', 'reviewed_at',
        'converted_student_id', 'extra',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'application_fee' => 'decimal:2',
            'paid_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'extra' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (OnlineAdmission $application): void {
            if (blank($application->application_no)) {
                $application->application_no = static::nextApplicationNo((int) ($application->school_id ?: current_school_id()));
            }
        });
    }

    /**
     * Next number within the school, e.g. OA-2026-0001. Soft-deleted rows count, so
     * numbers are never reused; the (school_id, application_no) unique index is the
     * backstop and OnlineAdmissionService::apply() retries on a race.
     */
    public static function nextApplicationNo(?int $schoolId = null): string
    {
        $prefix = 'OA-'.now()->format('Y').'-';

        $maxNo = static::withTrashed()->withoutGlobalScopes()
            ->where('school_id', $schoolId ?: current_school_id())
            ->where('application_no', 'like', $prefix.'%')
            ->max('application_no');

        $seq = $maxNo ? ((int) substr((string) $maxNo, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereIn('status', ['pending', 'under_review']);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function convertedStudent(): BelongsTo
    {
        return $this->belongsTo(FrontOffice::studentModel(), 'converted_student_id');
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.(string) $this->last_name);
    }

    public function isConverted(): bool
    {
        return $this->converted_student_id !== null;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }
}
