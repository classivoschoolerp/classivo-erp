<?php

namespace Classivo\Communication\Services;

use Classivo\Communication\Communication\Recipient;
use Classivo\Communication\Models\FeedbackReply;
use Classivo\Communication\Models\FeedbackSubmission;
use Classivo\Communication\Support\RoleHolders;
use Classivo\Hr\Models\Staff;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Notifications around feedback: the subject teacher and admins on a new
 * submission, and the submitter on a reply or resolution. Anonymous feedback
 * keeps the submitter unknown, so nobody is notified back.
 */
class FeedbackNotifier
{
    public function __construct(private CommunicationService $comms) {}

    public function newSubmission(FeedbackSubmission $submission): void
    {
        $recipients = collect();

        if ($submission->subject_type === 'teacher' && $submission->subject_id) {
            $staff = Staff::query()->find($submission->subject_id);
            if ($staff) {
                $recipients->push(Recipient::fromStaff($staff));
            }
        }

        $recipients = $recipients->merge($this->adminRecipients());

        $this->dispatch($recipients, __('classivo-communication::communication.feedback.notify.new_subject'), __('classivo-communication::communication.feedback.notify.new_body', [
            'category' => $submission->category ? __('classivo-communication::communication.feedback.category.'.$submission->category) : __('classivo-communication::communication.feedback.general'),
            'subject' => $submission->subjectLabel(),
            'submitter' => $submission->submitterName(),
        ]), 'feedback_new');
    }

    public function replyPosted(FeedbackSubmission $submission, FeedbackReply $reply): void
    {
        $recipients = $this->submitterRecipients($submission);

        if ($recipients->isEmpty()) {
            return;
        }

        // The submitter replying in their own thread does not notify themselves.
        if ($reply->author_id !== null && (int) $reply->author_id === (int) $submission->submitted_by) {
            return;
        }

        $this->comms->dispatchEvent('feedback_reply', $recipients, [], [
            'school_id' => $submission->school_id,
            'fallback' => [
                'subject' => __('classivo-communication::communication.feedback.notify.reply_subject'),
                'body' => __('classivo-communication::communication.feedback.notify.reply_body', [
                    'subject' => $submission->subjectLabel(),
                    'message' => Str::limit($reply->message, 120),
                ]),
            ],
        ]);
    }

    public function resolved(FeedbackSubmission $submission): void
    {
        $this->dispatch($this->submitterRecipients($submission), __('classivo-communication::communication.feedback.notify.resolved_subject'), __('classivo-communication::communication.feedback.notify.resolved_body', [
            'subject' => $submission->subjectLabel(),
        ]), 'feedback_resolved');
    }

    private function submitterRecipients(FeedbackSubmission $submission): Collection
    {
        if ($submission->is_anonymous || ! $submission->submitted_by) {
            return collect();
        }

        $user = config('classivo.user_model')::query()->find($submission->submitted_by);

        return $user ? collect([Recipient::fromUser($user)]) : collect();
    }

    /** @return Collection<int, Recipient> users holding the configured admin role */
    private function adminRecipients(): Collection
    {
        return RoleHolders::of((string) config('classivo-communication.admin_role'))->map(fn (Model $user): Recipient => Recipient::fromUser($user));
    }

    private function dispatch(Collection $recipients, string $subject, string $body, string $event): void
    {
        if ($recipients->isEmpty()) {
            return;
        }

        try {
            $this->comms->send('email', $recipients, ['subject' => $subject, 'body' => $body], ['event' => $event]);
        } catch (\Throwable) {
            // Feedback must never fail because mail delivery is misconfigured.
        }
    }
}
