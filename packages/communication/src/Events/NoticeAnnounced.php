<?php

namespace Classivo\Communication\Events;

use Classivo\Communication\Models\Notice;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired once when a live notice is announced. Other modules (for example a push
 * delivery layer) can listen to this instead of being called from here.
 */
class NoticeAnnounced
{
    use Dispatchable;

    public function __construct(public Notice $notice) {}
}
