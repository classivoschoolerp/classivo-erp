<?php

namespace Classivo\Communication\Communication\Channels;

class WhatsAppChannel extends GatewayChannel
{
    public function key(): string
    {
        return 'whatsapp';
    }
}
