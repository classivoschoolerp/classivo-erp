<?php

namespace Classivo\FrontOffice\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * ContactEnquiry: a message submitted through the public contact form, with a
 * new / read / replied lifecycle. Tenant + branch scoped, soft-deleting.
 */
class ContactEnquiry extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const STATUSES = ['new', 'read', 'replied'];

    public const STATUS_COLORS = ['new' => 'warning', 'read' => 'info', 'replied' => 'success'];

    protected $fillable = ['school_id', 'branch_id', 'name', 'email', 'phone', 'subject', 'message', 'status'];
}
