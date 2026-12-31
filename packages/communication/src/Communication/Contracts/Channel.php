<?php

namespace Classivo\Communication\Communication\Contracts;

use Classivo\Communication\Communication\DeliveryResult;

/** A pluggable outbound delivery channel (email, SMS, WhatsApp). */
interface Channel
{
    /** The channel key: email | sms | whatsapp. */
    public function key(): string;

    /**
     * Deliver one message to one address.
     *
     * @param  array<string, mixed>  $meta  extra data (dlt_template_id, from, ...)
     */
    public function send(string $to, ?string $subject, string $body, array $meta = []): DeliveryResult;
}
