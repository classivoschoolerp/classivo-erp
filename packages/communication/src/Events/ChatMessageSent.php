<?php

namespace Classivo\Communication\Events;

use Classivo\Communication\Models\Message;
use Illuminate\Foundation\Events\Dispatchable;

/** Fired after a one-to-one chat message has been saved and its notification dispatched. */
class ChatMessageSent
{
    use Dispatchable;

    public function __construct(public Message $message) {}
}
