<?php

namespace Classivo\FrontOffice\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\FrontOffice\Support\FrontOffice;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Visitor: a gate/reception visitor log. Duration is computed on check-out and stored
 * in duration_minutes. The visitor photo and the ID document photo are two separate
 * path columns on the configured disk. Tenant + branch scoped, soft-deleting.
 */
class Visitor extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const MEETING_TYPES = ['staff', 'student', 'other'];

    protected $fillable = [
        'school_id', 'branch_id', 'visit_purpose_id', 'meeting_with_type', 'meeting_with_id',
        'meeting_with_name', 'name', 'phone', 'id_card_no', 'num_persons', 'date', 'in_time',
        'out_time', 'duration_minutes', 'token_no', 'note', 'photo_path', 'id_photo_path',
    ];

    protected function casts(): array
    {
        return ['date' => 'date', 'num_persons' => 'integer', 'duration_minutes' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (Visitor $visitor): void {
            if (blank($visitor->token_no)) {
                $visitor->token_no = static::nextTokenNo();
            }
            if (blank($visitor->in_time)) {
                $visitor->in_time = now()->format('H:i');
            }
            if (blank($visitor->date)) {
                $visitor->date = FrontOffice::today();
            }
        });
    }

    /** yymmdd-001 style token, numbered within the day. */
    public static function nextTokenNo(): string
    {
        $seq = static::withTrashed()->withoutGlobalScopes()
            ->whereDate('date', FrontOffice::today())
            ->count() + 1;

        return now()->format('ymd').'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }

    /** Stamp the out time and compute the visit duration in minutes. */
    public function checkOut(?string $outTime = null): self
    {
        $outTime ??= now()->format('H:i');

        $this->out_time = $outTime;
        $this->duration_minutes = $this->computeDuration($outTime);
        $this->save();

        return $this;
    }

    public function isCheckedOut(): bool
    {
        return ! blank($this->out_time);
    }

    protected function computeDuration(string $outTime): ?int
    {
        if (blank($this->in_time)) {
            return null;
        }

        $in = Carbon::parse($this->in_time);
        $out = Carbon::parse($outTime);

        return $out->lessThan($in) ? null : (int) $in->diffInMinutes($out);
    }

    /** "Xh Ym" for the stored duration. */
    protected function duration(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->duration_minutes === null
            ? null
            : static::formatMinutes($this->duration_minutes));
    }

    public static function formatMinutes(int $minutes): string
    {
        $hours = intdiv($minutes, 60);

        return $hours > 0 ? $hours.'h '.($minutes % 60).'m' : $minutes.'m';
    }

    /**
     * Minutes since check-in for a visitor still inside, null once checked out. Built from
     * `date` + `in_time` so a visitor left open from yesterday does not read as "0m".
     */
    public function elapsedMinutes(?Carbon $now = null): ?int
    {
        if (blank($this->in_time) || $this->isCheckedOut()) {
            return null;
        }

        $now ??= now();
        $date = $this->date?->toDateString() ?? $now->toDateString();
        $start = Carbon::parse($date.' '.$this->in_time);

        return $start->greaterThan($now) ? 0 : (int) $start->diffInMinutes($now);
    }

    /** Who the visitor came to see: the typed name, else the linked staff/student name. */
    protected function meetingWithLabel(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! blank($this->meeting_with_name)) {
                return $this->meeting_with_name;
            }

            return $this->meetingWithRecord()?->full_name;
        });
    }

    /** The linked staff or student record, when the visit names one. */
    public function meetingWithRecord(): ?Model
    {
        if ($this->meeting_with_id === null) {
            return null;
        }

        $class = match ($this->meeting_with_type) {
            'staff' => FrontOffice::staffAvailable() ? FrontOffice::staffModel() : null,
            'student' => FrontOffice::studentModel(),
            default => null,
        };

        return $class ? $class::query()->find($this->meeting_with_id) : null;
    }

    public function purpose(): BelongsTo
    {
        return $this->belongsTo(VisitPurpose::class, 'visit_purpose_id');
    }
}
