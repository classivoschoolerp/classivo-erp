<?php

namespace Classivo\Communication\Communication\Channels;

class SmsChannel extends GatewayChannel
{
    public function key(): string
    {
        return 'sms';
    }
}
