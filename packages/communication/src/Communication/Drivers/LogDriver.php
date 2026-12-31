<?php

namespace Classivo\Communication\Communication\Drivers;

use Classivo\Communication\Communication\Contracts\GatewayDriver;
use Classivo\Communication\Communication\DeliveryResult;
use Illuminate\Support\Facades\Log;

/**
 * The only built-in SMS / WhatsApp driver. It writes a log line and reports the
 * message as sent with gateway `log`; nothing leaves the server. The
 * communication log screen shows such rows as "Logged (not sent)".
 */
class LogDriver implements GatewayDriver
{
    public function __construct(private string $channel = 'sms') {}

    public function send(string $to, string $body, array $meta = []): DeliveryResult
    {
        Log::info("[communication:{$this->channel}] to {$to}: {$body}", $meta);

        return DeliveryResult::sent('log', 'Logged only (no gateway driver configured).', $this->credits($body));
    }

    private function credits(string $body): int
    {
        if ($this->channel !== 'sms') {
            return 0;
        }

        $len = max(1, (int) config('classivo-communication.sms_credit_length', 160));

        return max(1, (int) ceil(mb_strlen($body) / $len));
    }
}
