<?php

namespace Classivo\FrontOffice\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * PhoneCallLog: an incoming/outgoing call record with an optional next follow-up
 * date, duration and description. Tenant + branch scoped, soft-deleting.
 */
class PhoneCallLog extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const CALL_TYPES = ['incoming', 'outgoing'];

    protected $fillable = [
        'school_id', 'branch_id', 'name', 'phone', 'date', 'call_type',
        'next_follow_up_date', 'duration', 'description', 'note',
    ];

    protected function casts(): array
    {
        return ['date' => 'date', 'next_follow_up_date' => 'date'];
    }
}
