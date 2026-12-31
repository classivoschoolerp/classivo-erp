<?php

namespace Classivo\Communication\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One row per recipient per outbound message: the audit trail written by every channel. */
class CommunicationLog extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const CHANNELS = ['sms', 'email', 'whatsapp', 'in_app'];

    public const STATUSES = ['queued', 'sent', 'delivered', 'failed'];

    protected $fillable = [
        'school_id', 'branch_id', 'channel', 'event', 'recipient_type', 'recipient_id', 'recipient_name',
        'recipient_address', 'template_type', 'template_id', 'subject', 'message', 'status', 'gateway',
        'gateway_response', 'credits', 'sent_by', 'sent_at',
    ];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['status' => 'queued', 'credits' => 0];

    protected function casts(): array
    {
        return ['credits' => 'integer', 'sent_at' => 'datetime'];
    }

    public function recipient(): MorphTo
    {
        return $this->morphTo();
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'sent_by');
    }

    /**
     * True when the row is recorded as sent but only ever reached the `log`
     * driver: nothing left the server. "Sent" then means "written to a log".
     */
    public function wasLoggedNotSent(): bool
    {
        return in_array($this->status, ['sent', 'delivered'], true)
            && preg_match('/(^|:)(log|array)$/', (string) $this->gateway) === 1;
    }

    public function statusLabel(): string
    {
        if ($this->wasLoggedNotSent()) {
            return __('classivo-communication::communication.log_status.logged');
        }

        return __('classivo-communication::communication.log_status.'.$this->status);
    }

    public function statusColor(): string
    {
        if ($this->wasLoggedNotSent()) {
            return 'gray';
        }

        return match ($this->status) {
            'sent', 'delivered' => 'success',
            'failed' => 'danger',
            default => 'warning',
        };
    }
}
