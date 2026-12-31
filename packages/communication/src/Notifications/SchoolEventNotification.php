<?php

namespace Classivo\Communication\Notifications;

use Classivo\Communication\Models\NotificationSetting;
use Illuminate\Notifications\Notification;

/**
 * The in-app (database) notification written for the `in_app` channel. It is
 * read back from the host app's `notifications` table.
 */
class SchoolEventNotification extends Notification
{
    public function __construct(
        public string $event,
        public string $title,
        public string $body,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'title' => $this->title,
            'body' => $this->body,
            'category' => self::categoryFor($this->event),
        ];
    }

    public static function categoryFor(string $event): string
    {
        return match ($event) {
            'fee_reminder', 'fee_received' => 'fee',
            'absent', 'low_attendance', 'leave_approved', 'leave_rejected' => 'attendance',
            'exam_result' => 'exam',
            'homework' => 'homework',
            default => 'notice',
        };
    }

    public static function titleFor(string $event): string
    {
        return NotificationSetting::eventOptions()[$event] ?? __('classivo-communication::communication.notification');
    }
}
