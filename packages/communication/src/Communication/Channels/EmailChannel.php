<?php

namespace Classivo\Communication\Communication\Channels;

use Classivo\Communication\Communication\Contracts\Channel;
use Classivo\Communication\Communication\DeliveryResult;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Email through Laravel Mail. It honours the app's MAIL_MAILER; a specific
 * mailer can be pinned with `classivo-communication.channels.email.mailer`.
 */
class EmailChannel implements Channel
{
    public function key(): string
    {
        return 'email';
    }

    public function send(string $to, ?string $subject, string $body, array $meta = []): DeliveryResult
    {
        if ($to === '') {
            return DeliveryResult::failed('mail', 'No recipient address');
        }

        $mailer = config('classivo-communication.channels.email.mailer');
        $driver = $mailer ?: config('mail.default');

        try {
            Mail::mailer($mailer)->html($body, function ($message) use ($to, $subject): void {
                $from = (array) config('classivo-communication.channels.email.from');

                $message->to($to)->subject($subject ?: '(no subject)');

                if (! empty($from['address'])) {
                    $message->from($from['address'], $from['name'] ?? null);
                }
            });

            return DeliveryResult::sent('mail:'.$driver, 'Dispatched via Laravel Mail ('.$driver.').');
        } catch (Throwable $e) {
            Log::error('[communication] email send failed: '.$e->getMessage(), ['to' => $to]);

            return DeliveryResult::failed('mail:'.$driver, $e->getMessage());
        }
    }
}
