<?php

namespace Classivo\Library\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Library\Support\Library;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * LibraryMember (spec §16 "Add Library Member") — a borrower who is EITHER a student
 * OR a staff member (exactly one of student_id / staff_id is set; see the migration
 * for the design rationale). `card_no` is unique per school and auto-generated
 * ("LIB0001", …) when left blank. Tenant + branch scoped, soft-deleting.
 */
class LibraryMember extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    /** Status value => translated label. */
    public static function statusLabels(): array
    {
        return [
            'active' => __('classivo-library::library.enums.member.active'),
            'inactive' => __('classivo-library::library.enums.member.inactive'),
        ];
    }

    protected $fillable = [
        'school_id',
        'branch_id',
        'student_id',
        'staff_id',
        'card_no',
        'max_books',
        'join_date',
        'expiry_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'max_books' => 'integer',
            'join_date' => 'date',
            'expiry_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (LibraryMember $member): void {
            if (blank($member->getAttribute('card_no'))) {
                $member->setAttribute('card_no', static::nextCardNo($member->school_id ?? current_school_id()));
            }

            if (blank($member->getAttribute('join_date'))) {
                $member->setAttribute('join_date', now());
            }
        });
    }

    /** Next sequential library card number ("LIB0001") for a school. */
    public static function nextCardNo(int $schoolId): string
    {
        $last = static::withTrashed()
            ->where('school_id', $schoolId)
            ->where('card_no', 'like', 'LIB%')
            ->orderByDesc('id')
            ->value('card_no');

        $next = $last ? ((int) substr($last, 3)) + 1 : 1;

        return 'LIB'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    // ---------------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------------

    public function student(): BelongsTo
    {
        return $this->belongsTo(Library::studentModel());
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Library::staffModel());
    }

    public function bookIssues(): HasMany
    {
        return $this->hasMany(BookIssue::class)->latest('issue_date');
    }

    /** Currently-outstanding (not yet returned) lendings for this member. */
    public function activeIssues(): HasMany
    {
        return $this->hasMany(BookIssue::class)->where('status', 'issued');
    }

    // ---------------------------------------------------------------------
    // Derived attributes / helpers
    // ---------------------------------------------------------------------

    /** Display name of the underlying student or staff record, or a dash. */
    public function getMemberNameAttribute(): string
    {
        return $this->student?->full_name ?? $this->staff?->full_name ?? '—';
    }

    /** "Student" / "Staff" — the kind of borrower this card belongs to. */
    public function getMemberTypeLabelAttribute(): string
    {
        return $this->student_id
            ? __('classivo-library::library.enums.member.student')
            : ($this->staff_id ? __('classivo-library::library.enums.member.staff') : '—');
    }

    public function isActive(): bool
    {
        return $this->status === 'active'
            && ($this->expiry_date === null || ! $this->expiry_date->isPast());
    }

    /** Count of books currently on loan to this member. */
    public function getActiveIssuesCountAttribute(): int
    {
        return $this->activeIssues()->count();
    }

    public function canBorrow(): bool
    {
        return $this->isActive() && $this->active_issues_count < (int) $this->max_books;
    }

    /** Inline-SVG data-URI QR encoding the card number (spec §16 member cards). */
    public function getQrAttribute(): string
    {
        return Library::qr((string) $this->card_no);
    }
}
