<?php

namespace Classivo\Communication\Services;

use Classivo\Communication\Communication\Recipient;
use Classivo\Communication\Models\Task;
use Classivo\Communication\Support\RoleHolders;
use Classivo\Hr\Models\Staff;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Notifications for work allocation: a duty is assigned, a task is overdue. A
 * thin adapter over CommunicationService::send().
 */
class WorkAllocationNotifier
{
    public function __construct(private CommunicationService $comms) {}

    public function assigned(Task $task, Staff $staff): void
    {
        $this->dispatch(collect([Recipient::fromStaff($staff)]), __('classivo-communication::communication.tasks.notify.assigned_subject'), __('classivo-communication::communication.tasks.notify.assigned_body', [
            'category' => Task::categoryOptions()[$task->category] ?? $task->category,
            'title' => $task->title,
            'due' => $task->due_at ? __('classivo-communication::communication.tasks.notify.due', ['at' => $task->due_at->format('d M Y H:i')]) : '',
            'priority' => Task::priorityOptions()[$task->priority] ?? $task->priority,
        ]), 'task_assigned');
    }

    public function overdue(Task $task): void
    {
        $recipients = $task->assignments()
            ->whereNotIn('status', ['completed'])
            ->with('staff')
            ->get()
            ->map(fn ($a): ?Recipient => $a->staff ? Recipient::fromStaff($a->staff) : null)
            ->filter()
            ->values();

        $recipients = $recipients->merge($this->adminRecipients());

        $this->dispatch($recipients, __('classivo-communication::communication.tasks.notify.overdue_subject'), __('classivo-communication::communication.tasks.notify.overdue_body', [
            'title' => $task->title,
            'due' => optional($task->due_at)->format('d M Y H:i') ?? '-',
        ]), 'task_overdue');
    }

    /** @return Collection<int, Recipient> */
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
            // A duty action must never fail because notification delivery is misconfigured.
        }
    }
}
