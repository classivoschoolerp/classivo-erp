<?php

namespace Classivo\Communication\Services;

use Classivo\Communication\Communication\Recipient;
use Classivo\Communication\Models\Diary;
use Illuminate\Support\Collection;

/**
 * Nudges the families who have not yet acknowledged a diary entry. A thin adapter
 * over CommunicationService::send(): one communication_logs row per recipient.
 *
 * It reports HOW MANY it reached, because "0 reminded" is a different answer from
 * "everyone has already signed". Delivery failures are swallowed: a reminder that
 * cannot be sent must not break the tracker screen.
 */
class DiaryNotifier
{
    public function __construct(
        private CommunicationService $comms,
        private DiaryAudienceResolver $audience,
    ) {}

    /** @return Collection<int, Recipient> the recipients that were nudged */
    public function remind(Diary $diary, ?string $note = null): Collection
    {
        $recipients = $this->audience->outstandingRecipients($diary);

        if ($recipients->isEmpty()) {
            return $recipients;
        }

        $body = __('classivo-communication::communication.diary.reminder_body', [
            'date' => optional($diary->date)->format('d M Y') ?? now()->format('d M Y'),
            'title' => $diary->title,
        ]).($note !== null && $note !== '' ? ' '.$note : '');

        try {
            $this->comms->send('email', $recipients, [
                'subject' => __('classivo-communication::communication.diary.reminder_subject'),
                'body' => $body,
            ], ['event' => 'diary_reminder']);
        } catch (\Throwable) {
            // A misconfigured mail gateway must not take the tracker screen down.
        }

        return $recipients;
    }
}
