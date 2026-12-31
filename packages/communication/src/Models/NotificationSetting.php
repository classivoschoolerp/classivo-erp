<?php

namespace Classivo\Communication\Models;

use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Core\Tenancy\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One event x channel toggle that gates automatic notifications, with a
 * per-event recipients list. Missing rows mean disabled (fail closed).
 */
class NotificationSetting extends Model
{
    use BelongsToTenant, SoftDeletes;

    /** Trigger events that can be gated. */
    public const EVENTS = [
        'admission', 'credentials', 'fee_reminder', 'fee_received', 'absent', 'exam_result', 'homework',
        'leave_approved', 'leave_rejected', 'low_attendance', 'birthday', 'notice', 'feedback_reply',
        'message',
    ];

    /** Channels an event can fire on. `in_app` is a database notification. */
    public const CHANNELS = ['in_app', 'email', 'sms', 'whatsapp'];

    /** Audiences a notification can target. */
    public const RECIPIENTS = ['Student', 'Parent', 'Teacher', 'Admin'];

    protected $fillable = ['school_id', 'event', 'channel', 'is_enabled', 'recipients'];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['is_enabled' => false];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean', 'recipients' => 'array'];
    }

    /** @return array<string, string> */
    public static function eventOptions(): array
    {
        $out = [];
        foreach (self::EVENTS as $e) {
            $out[$e] = __('classivo-communication::communication.events.'.$e);
        }

        return $out;
    }

    public static function channelEnabled(string $event, string $channel, ?int $schoolId = null): bool
    {
        return static::scopedQuery($schoolId)
            ->where('event', $event)->where('channel', $channel)->where('is_enabled', true)->exists();
    }

    /** @return list<string> channels enabled for an event */
    public static function enabledChannels(string $event, ?int $schoolId = null): array
    {
        return static::scopedQuery($schoolId)
            ->where('event', $event)->where('is_enabled', true)->pluck('channel')->all();
    }

    /**
     * Is this event enabled on any channel for ANY school? The deliberately
     * cross-school bail-out a scheduled sweep uses before it walks every school
     * (birthday wishes, low attendance). Per-school gating still happens inside
     * CommunicationService::dispatchEvent(), which is handed each audience's school.
     */
    public static function enabledForAnySchool(string $event): bool
    {
        return static::query()->withoutGlobalScope(TenantScope::class)
            ->where('event', $event)->where('is_enabled', true)->exists();
    }

    /**
     * Base query pinned to ONE school when the caller can name it. Console
     * queries are not constrained by the tenant scope, so a scheduled sweep that
     * spans schools must name the school explicitly.
     */
    protected static function scopedQuery(?int $schoolId): Builder
    {
        if ($schoolId === null) {
            return static::query();
        }

        return static::query()->withoutGlobalScope(TenantScope::class)->where('school_id', $schoolId);
    }
}
