<?php

namespace Classivo\Communication\Communication\Channels;

use Classivo\Communication\Communication\ChannelManager;
use Classivo\Communication\Communication\Contracts\Channel;
use Classivo\Communication\Communication\DeliveryResult;
use Throwable;

/**
 * Shared base for the driver-backed channels (SMS, WhatsApp). The driver named in
 * config `classivo-communication.channels.<key>.driver` is resolved from the
 * ChannelManager. A name nobody registered falls back to the log driver, so a
 * typo never breaks a send, and a driver that throws is reported as `failed`.
 */
abstract class GatewayChannel implements Channel
{
    public function __construct(protected ChannelManager $manager) {}

    public function send(string $to, ?string $subject, string $body, array $meta = []): DeliveryResult
    {
        if ($to === '') {
            return DeliveryResult::failed('none', 'No recipient address');
        }

        $name = (string) config("classivo-communication.channels.{$this->key()}.driver", 'log');

        try {
            return $this->manager->driver($this->key(), $name)->send($to, $body, $meta);
        } catch (Throwable $e) {
            return DeliveryResult::failed($name, $e->getMessage());
        }
    }
}
