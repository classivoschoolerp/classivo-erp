<?php

namespace Classivo\Communication\Communication;

use Classivo\Communication\Communication\Channels\EmailChannel;
use Classivo\Communication\Communication\Channels\SmsChannel;
use Classivo\Communication\Communication\Channels\WhatsAppChannel;
use Classivo\Communication\Communication\Contracts\Channel;
use Classivo\Communication\Communication\Contracts\GatewayDriver;
use Classivo\Communication\Communication\Drivers\LogDriver;
use Closure;
use InvalidArgumentException;

/**
 * Resolves outbound {@see Channel}s by key and the SMS / WhatsApp
 * {@see GatewayDriver}s behind them. Registered as a singleton.
 *
 * `in_app` is not here: it is a database notification written by the
 * CommunicationService, not an outbound gateway.
 */
class ChannelManager
{
    /** @var array<string, Channel> */
    protected array $channels = [];

    /** @var array<string, class-string<Channel>> */
    protected array $map = [
        'sms' => SmsChannel::class,
        'email' => EmailChannel::class,
        'whatsapp' => WhatsAppChannel::class,
    ];

    /** @var array<string, array<string, Closure(): GatewayDriver>> */
    protected array $drivers = [];

    public function channel(string $key): Channel
    {
        if (! isset($this->map[$key])) {
            throw new InvalidArgumentException("Unknown communication channel [{$key}].");
        }

        return $this->channels[$key] ??= app($this->map[$key]);
    }

    public function supports(string $key): bool
    {
        return isset($this->map[$key]);
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys($this->map);
    }

    /** Register a vendor gateway for the `sms` or `whatsapp` channel under a driver name. */
    public function extend(string $channel, string $name, Closure $factory): static
    {
        $this->drivers[$channel][$name] = $factory;

        return $this;
    }

    /** The named driver for a channel; an unregistered name falls back to the log driver. */
    public function driver(string $channel, string $name): GatewayDriver
    {
        if (isset($this->drivers[$channel][$name])) {
            return ($this->drivers[$channel][$name])();
        }

        return new LogDriver($channel);
    }
}
