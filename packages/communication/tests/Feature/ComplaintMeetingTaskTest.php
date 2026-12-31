<?php

namespace Classivo\Communication\Tests\Feature;

use Classivo\Communication\Models\CommunicationLog;
use Classivo\Communication\Models\Complaint;
use Classivo\Communication\Models\ComplaintType;
use Classivo\Communication\Models\Event;
use Classivo\Communication\Models\ParentTeacherMeeting;
use Classivo\Communication\Models\Task;
use Classivo\Communication\Services\TaskService;
use Classivo\Communication\Services\WorkAllocationNotifier;
use Classivo\Communication\Tests\TestCase;

class ComplaintMeetingTaskTest extends TestCase
{
    public function test_complaints_get_sequential_numbers_and_a_type(): void
    {
        $this->foundation();
        $type = ComplaintType::create(['name' => 'Transport']);

        $first = Complaint::create(['date' => '2026-12-01', 'complaint_type_id' => $type->id, 'description' => 'Late bus']);
        $second = Complaint::create(['date' => '2026-12-02']);

        $this->assertSame('CMP-0001', $first->complaint_no);
        $this->assertSame('CMP-0002', $second->complaint_no);
        $this->assertSame('Transport', $first->type->name);
        $this->assertSame(1, $type->complaints()->count());
        $this->assertTrue($first->isOpen());
    }

    public function test_complaint_workflow(): void
    {
        $this->foundation();
        $staff = $this->makeStaff();
        $resolver = $this->makeUser();

        $complaint = Complaint::create(['date' => '2026-12-01']);
        $complaint->assignTo($staff->id);
        $this->assertSame('in_progress', $complaint->fresh()->status);
        $this->assertSame($staff->id, $complaint->fresh()->assignedStaff->id);

        $complaint->resolve('Spoke to the driver', $resolver->id);
        $fresh = $complaint->fresh();
        $this->assertSame('resolved', $fresh->status);
        $this->assertSame('Spoke to the driver', $fresh->action_taken);
        $this->assertSame($resolver->id, $fresh->resolver->id);
        $this->assertFalse($fresh->isOpen());

        $other = Complaint::create(['date' => '2026-12-03']);
        $other->dismiss('Duplicate', $resolver->id);
        $this->assertSame('dismissed', $other->fresh()->status);
        $this->assertSame('Duplicate', $other->fresh()->rejection_remark);

        $other->resolve('Reopened and fixed');
        $this->assertNull($other->fresh()->rejection_remark, 'resolving clears an earlier dismissal reason');
    }

    public function test_meeting_confirm_and_decline(): void
    {
        $this->foundation();
        [$teacherUser, $staff] = $this->makeTeacher($this->sectionA);
        $student = $this->makeStudent($this->sectionA);
        $parent = $this->makeUser('Parent');

        $meeting = ParentTeacherMeeting::create([
            'staff_id' => $staff->id, 'student_id' => $student->id, 'requested_by' => $parent->id,
            'scheduled_at' => '2026-12-10 10:00:00', 'note' => 'About marks',
        ]);
        $this->assertSame('requested', $meeting->status);
        $this->assertSame($parent->id, $meeting->requester->id);

        $meeting->confirm($teacherUser->id, 'See you then', '2026-12-10 11:30:00');
        $fresh = $meeting->fresh();
        $this->assertSame('confirmed', $fresh->status);
        $this->assertSame('2026-12-10 11:30:00', $fresh->scheduled_at->format('Y-m-d H:i:s'));
        $this->assertSame($teacherUser->id, $fresh->responder->id);
        $this->assertNotNull($fresh->responded_at);

        $other = ParentTeacherMeeting::create(['staff_id' => $staff->id, 'student_id' => $student->id, 'scheduled_at' => '2026-12-11 10:00:00']);
        $other->decline($teacherUser->id, 'On leave');
        $this->assertSame('declined', $other->fresh()->status);
        $this->assertSame('On leave', $other->fresh()->response_note);
        $this->assertSame('2026-12-11 10:00:00', $other->fresh()->scheduled_at->format('Y-m-d H:i:s'));
    }

    public function test_creating_a_task_assigns_and_notifies_each_member(): void
    {
        $this->foundation();
        $one = $this->makeStaff();
        $two = $this->makeStaff();

        $task = app(TaskService::class)->create([
            'title' => 'Invigilation', 'category' => 'exam_duty', 'priority' => 'high', 'due_at' => now()->addDays(2),
            'staff_ids' => [$one->id, $two->id, $one->id], 'checklist' => ['Collect papers', ['label' => 'Count sheets'], '  '],
        ]);

        $this->assertSame(2, $task->assignments()->count(), 'duplicate ids are collapsed');
        $this->assertSame(['Collect papers', 'Count sheets'], $task->checklistItems()->pluck('label')->all());
        $this->assertSame(['assigned'], $task->assignments()->pluck('status')->unique()->all());
        $this->assertSame('open', $task->status);

        $logs = CommunicationLog::query()->where('event', 'task_assigned')->get();
        $this->assertCount(2, $logs);
        $this->assertStringContainsString('Invigilation', $logs[0]->message);
        $this->assertStringContainsString('High', $logs[0]->message);
    }

    public function test_updating_a_task_only_notifies_new_assignees_and_keeps_started_work(): void
    {
        $this->foundation();
        [$one, $two, $three] = [$this->makeStaff(), $this->makeStaff(), $this->makeStaff()];
        $service = app(TaskService::class);
        $task = $service->create(['title' => 'Decorate hall', 'staff_ids' => [$one->id, $two->id]]);
        $task->assignments()->where('staff_id', $one->id)->first()->updateStatus('in_progress');
        CommunicationLog::query()->delete();

        $service->update($task, ['title' => 'Decorate main hall', 'staff_ids' => [$three->id], 'checklist' => ['Balloons']]);

        $this->assertSame('Decorate main hall', $task->fresh()->title);
        $this->assertEqualsCanonicalizing([$one->id, $three->id], $task->assignments()->pluck('staff_id')->all(), 'started work is kept, untouched work is removed');
        $this->assertSame(1, CommunicationLog::query()->where('event', 'task_assigned')->count(), 'only the new assignee is notified');
        $this->assertSame(['Balloons'], $task->checklistItems()->pluck('label')->all());
    }

    public function test_task_status_rolls_up_from_assignments(): void
    {
        $this->foundation();
        [$one, $two] = [$this->makeStaff(), $this->makeStaff()];
        $task = app(TaskService::class)->create(['title' => 'Report', 'staff_ids' => [$one->id, $two->id]]);
        [$a, $b] = $task->assignments()->orderBy('id')->get()->all();

        $a->updateStatus('in_progress');
        $this->assertSame('in_progress', $task->fresh()->status);

        $a->updateStatus('submitted', 'Draft ready');
        $b->updateStatus('submitted');
        $this->assertSame('submitted', $task->fresh()->status);
        $this->assertSame('Draft ready', $a->fresh()->remarks);

        $a->markDone();
        $this->assertSame('submitted', $task->fresh()->status);
        $this->assertNotNull($a->fresh()->completed_at);

        $b->markDone();
        $this->assertSame('completed', $task->fresh()->status);

        $b->updateStatus('in_progress');
        $this->assertNull($b->fresh()->completed_at, 'reopening clears the completion time');
        $this->assertSame('in_progress', $task->fresh()->status);
    }

    public function test_a_cancelled_task_stays_cancelled(): void
    {
        $this->foundation();
        $staff = $this->makeStaff();
        $task = app(TaskService::class)->create(['title' => 'Old', 'staff_ids' => [$staff->id]]);

        $task->cancel();
        $task->assignments()->first()->markDone();

        $this->assertSame('cancelled', $task->fresh()->status);
    }

    public function test_overdue_and_open_scopes(): void
    {
        $this->foundation();
        $late = Task::create(['title' => 'Late', 'due_at' => now()->subDay()]);
        Task::create(['title' => 'Later', 'due_at' => now()->addDay()]);
        Task::create(['title' => 'Done late', 'due_at' => now()->subDay(), 'status' => 'completed']);
        Task::create(['title' => 'No date']);

        $this->assertSame(['Late'], Task::query()->overdue()->pluck('title')->all());
        $this->assertTrue($late->isOverdue());
        $this->assertSame(3, Task::query()->open()->count());
    }

    public function test_overdue_notification_reaches_unfinished_assignees(): void
    {
        $this->foundation();
        [$busy, $done] = [$this->makeStaff(), $this->makeStaff()];
        $task = app(TaskService::class)->create(['title' => 'Marks entry', 'due_at' => now()->subDay(), 'staff_ids' => [$busy->id, $done->id]]);
        $task->assignments()->where('staff_id', $done->id)->first()->markDone();
        CommunicationLog::query()->delete();

        app(WorkAllocationNotifier::class)->overdue($task->fresh());

        $this->assertSame([$busy->email], CommunicationLog::query()->where('event', 'task_overdue')->pluck('recipient_address')->all());
    }

    public function test_related_label_for_events_and_configured_types(): void
    {
        $this->foundation();
        $event = Event::create(['title' => 'Annual day', 'start_date' => '2026-12-20']);

        $task = Task::create(['title' => 'Stage', 'category' => 'event_duty', 'related_type' => 'event', 'related_id' => $event->id]);
        $this->assertSame('Annual day', $task->relatedLabel());

        $unknown = Task::create(['title' => 'X', 'related_type' => 'exam_schedule', 'related_id' => 5]);
        $this->assertNull($unknown->relatedLabel(), 'a type nobody configured has no label');

        config(['classivo-communication.task_related.exam_schedule' => Event::class]);
        $this->assertSame('Annual day', Task::create(['title' => 'Y', 'related_type' => 'exam_schedule', 'related_id' => $event->id])->relatedLabel());
        $this->assertNull(Task::create(['title' => 'Z'])->relatedLabel());
    }

    public function test_task_creator_and_session_are_stamped(): void
    {
        $this->foundation();
        $user = $this->userWith([]);

        $task = Task::create(['title' => 'Stamped']);

        $this->assertSame($user->id, $task->created_by);
        $this->assertSame($this->session->id, $task->session_id);
    }
}
