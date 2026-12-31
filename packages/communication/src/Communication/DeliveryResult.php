<?php

namespace Classivo\Communication\Communication;

/** The outcome of a single channel send; mapped onto a communication_logs row. */
class DeliveryResult
{
    public function __construct(
        public string $status,        // sent | failed | queued | delivered
        public string $gateway,       // driver key used (log, mail:smtp, ...)
        public ?string $response = null,
        public int $credits = 0,
    ) {}

    public static function sent(string $gateway, ?string $response = null, int $credits = 0): self
    {
        return new self('sent', $gateway, $response, $credits);
    }

    public static function failed(string $gateway, ?string $response = null): self
    {
        return new self('failed', $gateway, $response, 0);
    }

    public static function queued(string $gateway, ?string $response = null): self
    {
        return new self('queued', $gateway, $response, 0);
    }

    public function isSent(): bool
    {
        return in_array($this->status, ['sent', 'delivered'], true);
    }
}
