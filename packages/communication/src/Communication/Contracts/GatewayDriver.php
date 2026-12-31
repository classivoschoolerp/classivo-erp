<?php

namespace Classivo\Communication\Communication\Contracts;

use Classivo\Communication\Communication\DeliveryResult;

/**
 * A vendor gateway behind the SMS or WhatsApp channel. Only the `log` driver
 * ships with Classivo; implement this interface and register it with
 * ChannelManager::extend() to connect a real provider.
 */
interface GatewayDriver
{
    /** @param  array<string, mixed>  $meta  from, dlt_template_id, dlt_entity_id, dlt_sender_id, wa_template, ... */
    public function send(string $to, string $body, array $meta = []): DeliveryResult;
}
