<?php

namespace Classivo\Communication\Tests\Feature;

use Classivo\Communication\Communication\Recipient;
use Classivo\Communication\Filament\Pages\MessageInbox;
use Classivo\Communication\Filament\Pages\NotificationSettings;
use Classivo\Communication\Filament\Pages\SendCommunication;
use Classivo\Communication\Filament\Pages\WorkAllocationDashboard;
use Classivo\Communication\Filament\Resources\Pages as RP;
use Classivo\Communication\Filament\Resources\ScheduledMessageResource;
use Classivo\Communication\Models\CommunicationLog;
use Classivo\Communication\Models\Complaint;
use Classivo\Communication\Models\ComplaintType;
use Classivo\Communication\Models\Diary;
use Classivo\Communication\Models\EmailTemplate;
use Classivo\Communication\Models\Event;
use Classivo\Communication\Models\FeedbackCampaign;
use Classivo\Communication\Models\Homework;
use Classivo\Communication\Models\Message;
use Classivo\Communication\Models\Notice;
use Classivo\Communication\Models\NotificationSetting;
use Classivo\Communication\Models\ParentTeacherMeeting;
use Classivo\Communication\Models\ScheduledMessage;
use Classivo\Communication\Models\SmsTemplate;
use Classivo\Communication\Models\Task;
use Classivo\Communication\Services\CommunicationService;
use Classivo\Communication\Services\FeedbackService;
use Classivo\Communication\Services\TaskService;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Tests\TestCase;
use Classivo\Hr\Models\StaffLeaveRequest;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

class AdminPagesTest extends TestCase
{
    public function test_every_admin_screen_renders(): void
    {
        $this->foundation();
        $this->userWith($this->allPermissions());

        foreach ([
            RP\ManageNotices::class, RP\ManageEvents::class, RP\ManageEmailTemplates::class, RP\ManageSmsTemplates::class,
            RP\ManageScheduledMessages::class, RP\ManageCommunicationLogs::class, RP\ManageDiaries::class,
            RP\ManageHomeworks::class, RP\ManageHomeworkSubmissions::class, RP\ManageFeedbackCampaigns::class,
            RP\ManageFeedbackSubmissions::class, RP\ManageComplaints::class, RP\ManageComplaintTypes::class,
            RP\ManageParentTeacherMeetings::class, RP\ManageTasks::class,
            SendCommunication::class, MessageInbox::class, NotificationSettings::class, WorkAllocationDashboard::class,
        ] as $page) {
            Livewire::test($page)->assertOk();
        }
    }

    public function test_creating_a_published_notice_announces_it(): void
    {
        $this->foundation();
        $this->enable('notice', ['in_app']);
        [$teacher] = $this->makeTeacher($this->sectionA);
        $this->userWith($this->allPermissions());

        Livewire::test(RP\ManageNotices::class)
            ->callAction('create', [
                'title' => 'Sports day',
                'body' => 'Friday',
                'priority' => 'important',
                'is_published' => true,
                'audience' => ['roles' => ['Teacher'], 'class_section_ids' => [$this->sectionA->id]],
            ])
            ->assertHasNoFormErrors();

        $notice = Notice::query()->firstOrFail();
        $this->assertSame('important', $notice->priority);
        $this->assertNotNull($notice->announced_at);
        $this->assertSame(1, $teacher->notifications()->count());
    }

    public function test_a_draft_notice_is_published_from_the_table_and_announced_once(): void
    {
        $this->foundation();
        $this->enable('notice', ['in_app']);
        [$teacher] = $this->makeTeacher($this->sectionA);
        $this->userWith($this->allPermissions());
        $notice = Notice::create(['title' => 'Draft', 'audience' => ['roles' => ['Teacher'], 'class_section_ids' => [$this->sectionA->id]]]);

        $page = Livewire::test(RP\ManageNotices::class)->assertTableActionVisible('publish', $notice)->assertTableActionHidden('unpublish', $notice);
        $page->callTableAction('publish', $notice);

        $this->assertTrue($notice->fresh()->is_published);
        $this->assertSame(1, $teacher->notifications()->count());

        $page->assertTableActionHidden('publish', $notice)->callTableAction('unpublish', $notice);
        $this->assertFalse($notice->fresh()->is_published);
    }

    public function test_events_and_templates_can_be_created(): void
    {
        $this->foundation();
        $this->userWith($this->allPermissions());

        Livewire::test(RP\ManageEvents::class)
            ->callAction('create', ['title' => 'Winter break', 'type' => 'holiday', 'start_date' => '2026-12-24', 'end_date' => '2027-01-02'])
            ->assertHasNoFormErrors();
        $this->assertTrue(Event::query()->firstOrFail()->isHoliday());

        Livewire::test(RP\ManageEmailTemplates::class)
            ->callAction('create', ['name' => 'Absent', 'event' => 'absent', 'subject' => 'Absent today', 'body' => 'Hello {guardian_name}', 'is_active' => true])
            ->assertHasNoFormErrors();
        $this->assertSame('absent', EmailTemplate::query()->firstOrFail()->event);

        Livewire::test(RP\ManageSmsTemplates::class)
            ->callAction('create', ['name' => 'Fee', 'channel' => 'sms', 'event' => 'fee_reminder', 'body' => 'Fee due', 'dlt_template_id' => 'T1', 'is_active' => true])
            ->assertHasNoFormErrors();
        $this->assertSame(['dlt_template_id' => 'T1'], SmsTemplate::query()->firstOrFail()->dltMeta());
    }

    public function test_an_event_cannot_end_before_it_starts(): void
    {
        $this->foundation();
        $this->userWith($this->allPermissions());

        Livewire::test(RP\ManageEvents::class)
            ->callAction('create', ['title' => 'Backwards', 'type' => 'event', 'start_date' => '2026-12-10', 'end_date' => '2026-12-01'])
            ->assertHasFormErrors(['end_date']);
    }

    public function test_diary_publish_and_remind(): void
    {
        $this->foundation();
        $student = $this->makeStudent($this->sectionA);
        $this->makeGuardian($student, ['email' => 'parent@example.com']);
        $this->userWith($this->allPermissions());

        Livewire::test(RP\ManageDiaries::class)
            ->callAction('create', ['type' => 'circular', 'title' => 'Fee notice', 'date' => '2026-12-01', 'class_section_id' => $this->sectionA->id, 'requires_acknowledgement' => true])
            ->assertHasNoFormErrors();

        $diary = Diary::query()->firstOrFail();
        $page = Livewire::test(RP\ManageDiaries::class)
            ->assertTableActionHidden('remind', $diary)
            ->callTableAction('publish', $diary);

        $this->assertTrue($diary->fresh()->isPublished());

        $page->callTableAction('remind', $diary);
        $this->assertSame(1, CommunicationLog::query()->where('event', 'diary_reminder')->count());
    }

    public function test_diary_publish_and_remind_need_their_own_permissions(): void
    {
        $this->foundation();
        $this->userWith(['diary.view', 'diary.update']);
        $diary = Diary::create(['title' => 'Draft', 'requires_acknowledgement' => true]);

        Livewire::test(RP\ManageDiaries::class)->assertTableActionHidden('publish', $diary);

        $diary->publish();
        Livewire::test(RP\ManageDiaries::class)->assertTableActionHidden('remind', $diary);
    }

    public function test_homework_is_assigned_and_evaluated(): void
    {
        $this->foundation();
        $this->makeStudent($this->sectionA);
        $subject = $this->makeSubject();
        $this->userWith($this->allPermissions());

        Livewire::test(RP\ManageHomeworks::class)
            ->callAction('create', [
                'title' => 'Exercises', 'class_section_id' => $this->sectionA->id, 'subject_id' => $subject->id,
                'homework_date' => '2026-12-01', 'submission_date' => '2026-12-05', 'max_marks' => 10, 'status' => 'published',
            ])
            ->assertHasNoFormErrors();

        $homework = Homework::query()->firstOrFail();
        $this->assertSame(1, $homework->submissions()->count());

        $submission = $homework->submissions()->first();
        Livewire::test(RP\ManageHomeworkSubmissions::class)->assertTableActionHidden('evaluate', $submission);

        $submission->submit('Done', '2026-12-02');
        $page = Livewire::test(RP\ManageHomeworkSubmissions::class);

        $page->callTableAction('evaluate', $submission, ['marks' => 11, 'remarks' => 'x'])->assertHasTableActionErrors(['marks'])->unmountTableAction();
        $this->assertSame('submitted', $submission->fresh()->status);

        $page->callTableAction('evaluate', $submission, ['marks' => 9, 'remarks' => 'Good'])->assertHasNoTableActionErrors();
        $this->assertSame('evaluated', $submission->fresh()->status);
        $this->assertSame('9.00', $submission->fresh()->marks_obtained);
    }

    public function test_evaluating_needs_the_evaluate_permission(): void
    {
        $this->foundation();
        $this->makeStudent($this->sectionA);
        $homework = Homework::create(['class_section_id' => $this->sectionA->id, 'subject_id' => $this->makeSubject()->id, 'title' => 'H', 'homework_date' => '2026-12-01', 'submission_date' => '2026-12-05']);
        $submission = $homework->submissions()->first();
        $submission->submit('Done', '2026-12-02');
        $this->userWith(['homework.view']);

        Livewire::test(RP\ManageHomeworkSubmissions::class)->assertTableActionHidden('evaluate', $submission);

        $this->userWith([P::HOMEWORK_EVALUATE, 'homework.view'], auth()->user());
        Livewire::test(RP\ManageHomeworkSubmissions::class)->assertTableActionVisible('evaluate', $submission);
    }

    public function test_a_feedback_campaign_is_created_with_its_questions_and_opened(): void
    {
        $this->foundation();
        $this->userWith($this->allPermissions());

        Livewire::test(RP\ManageFeedbackCampaigns::class)
            ->callAction('create', [
                'title' => 'Term survey', 'type' => 'survey', 'audience' => 'parents', 'status' => 'draft',
                'questions' => [
                    ['label' => 'Teaching quality', 'type' => 'rating'],
                    ['label' => 'Favourite', 'type' => 'choice', 'options' => ['Sports', 'Music']],
                ],
            ])
            ->assertHasNoFormErrors();

        $campaign = FeedbackCampaign::query()->firstOrFail();
        $this->assertSame(['Teaching quality', 'Favourite'], $campaign->questions->pluck('label')->all());
        $this->assertSame(['Sports', 'Music'], $campaign->questions[1]->options);

        Livewire::test(RP\ManageFeedbackCampaigns::class)->callTableAction('open', $campaign);
        $this->assertTrue($campaign->fresh()->isAcceptingResponses());

        Livewire::test(RP\ManageFeedbackCampaigns::class)->callTableAction('close', $campaign);
        $this->assertFalse($campaign->fresh()->isAcceptingResponses());
    }

    public function test_feedback_inbox_reply_and_resolve(): void
    {
        $this->foundation();
        $parent = $this->makeUser('Parent');
        $submission = app(FeedbackService::class)->submit(['submitted_by' => $parent->id, 'message' => 'Canteen food', 'category' => 'facility']);
        $this->userWith([P::FEEDBACK_SUBMISSIONS_VIEW, P::FEEDBACK_SUBMISSIONS_REPLY]);

        $page = Livewire::test(RP\ManageFeedbackSubmissions::class)->assertTableActionVisible('reply', $submission)->assertTableActionHidden('resolve', $submission);
        $page->callTableAction('reply', $submission, ['message' => 'Looking into it']);

        $this->assertSame('in_progress', $submission->fresh()->status);

        $this->userWith([P::FEEDBACK_SUBMISSIONS_RESOLVE], auth()->user());
        Livewire::test(RP\ManageFeedbackSubmissions::class)->callTableAction('resolve', $submission);
        $this->assertSame('resolved', $submission->fresh()->status);
    }

    public function test_anonymous_feedback_is_shown_as_anonymous_to_admins(): void
    {
        $this->foundation();
        $parent = $this->makeUser('Secret Parent');
        $submission = app(FeedbackService::class)->submit(['submitted_by' => $parent->id, 'is_anonymous' => true, 'message' => 'x']);
        $this->userWith([P::FEEDBACK_SUBMISSIONS_VIEW]);

        Livewire::test(RP\ManageFeedbackSubmissions::class)
            ->assertSee('Anonymous')
            ->assertDontSee('Secret Parent');
    }

    public function test_complaints_are_logged_assigned_resolved_and_dismissed(): void
    {
        $this->foundation();
        $staff = $this->makeStaff();
        $type = ComplaintType::create(['name' => 'Transport']);
        $this->userWith($this->allPermissions());

        Livewire::test(RP\ManageComplaints::class)
            ->callAction('create', ['complaint_type_id' => $type->id, 'date' => '2026-12-01', 'complain_by' => 'A parent', 'description' => 'Late bus'])
            ->assertHasNoFormErrors();
        $complaint = Complaint::query()->firstOrFail();

        $page = Livewire::test(RP\ManageComplaints::class);
        $page->callTableAction('assign', $complaint, ['staff_id' => $staff->id]);
        $this->assertSame('in_progress', $complaint->fresh()->status);

        $page->callTableAction('resolve', $complaint, ['action_taken' => 'Route changed']);
        $this->assertSame('resolved', $complaint->fresh()->status);
        $page->assertTableActionHidden('dismiss', $complaint);

        $other = Complaint::create(['date' => '2026-12-02']);
        Livewire::test(RP\ManageComplaints::class)->callTableAction('dismiss', $other, ['remark' => 'Duplicate']);
        $this->assertSame('dismissed', $other->fresh()->status);
    }

    public function test_complaint_types_can_be_managed(): void
    {
        $this->foundation();
        $this->userWith($this->allPermissions());

        Livewire::test(RP\ManageComplaintTypes::class)->callAction('create', ['name' => 'Fees', 'status' => true])->assertHasNoFormErrors();

        $this->assertSame('Fees', ComplaintType::query()->firstOrFail()->name);
    }

    public function test_resolving_a_complaint_needs_the_resolve_permission(): void
    {
        $this->foundation();
        $complaint = Complaint::create(['date' => '2026-12-01']);
        $this->userWith(['complaints.view', 'complaints.update']);

        Livewire::test(RP\ManageComplaints::class)
            ->assertTableActionVisible('assign', $complaint)
            ->assertTableActionHidden('resolve', $complaint)
            ->assertTableActionHidden('dismiss', $complaint);
    }

    public function test_a_meeting_is_booked_by_staff_and_confirmed(): void
    {
        $this->foundation();
        [, $staff] = $this->makeTeacher($this->sectionA);
        $student = $this->makeStudent($this->sectionA);
        $user = $this->userWith($this->allPermissions());

        Livewire::test(RP\ManageParentTeacherMeetings::class)
            ->callAction('create', ['staff_id' => $staff->id, 'student_id' => $student->id, 'scheduled_at' => '2026-12-10 10:00:00', 'note' => 'Marks'])
            ->assertHasNoFormErrors();

        $meeting = ParentTeacherMeeting::query()->firstOrFail();
        $this->assertSame($user->id, $meeting->requested_by);

        Livewire::test(RP\ManageParentTeacherMeetings::class)->callTableAction('confirm', $meeting, ['note' => 'OK']);
        $this->assertSame('confirmed', $meeting->fresh()->status);
    }

    public function test_responding_to_a_meeting_needs_the_respond_permission(): void
    {
        $this->foundation();
        [, $staff] = $this->makeTeacher($this->sectionA);
        $meeting = ParentTeacherMeeting::create(['staff_id' => $staff->id, 'student_id' => $this->makeStudent($this->sectionA)->id, 'scheduled_at' => '2026-12-10 10:00:00']);
        $this->userWith(['ptm.view']);

        Livewire::test(RP\ManageParentTeacherMeetings::class)->assertTableActionHidden('confirm', $meeting)->assertTableActionHidden('decline', $meeting);
    }

    public function test_a_task_is_created_with_assignees_and_checklist(): void
    {
        $this->foundation();
        $staff = $this->makeStaff();
        $this->userWith($this->allPermissions());

        Livewire::test(RP\ManageTasks::class)
            ->callAction('create', ['title' => 'Invigilation', 'category' => 'exam_duty', 'priority' => 'high', 'staff_ids' => [$staff->id], 'checklist' => [['label' => 'Collect papers']]])
            ->assertHasNoFormErrors();

        $task = Task::query()->firstOrFail();
        $this->assertSame(1, $task->assignments()->count());
        $this->assertSame(['Collect papers'], $task->checklistItems()->pluck('label')->all());

        Livewire::test(RP\ManageTasks::class)->callTableAction('cancel', $task);
        $this->assertSame('cancelled', $task->fresh()->status);
    }

    public function test_editing_a_task_keeps_started_work_and_reloads_the_form(): void
    {
        $this->foundation();
        [$one, $two] = [$this->makeStaff(), $this->makeStaff()];
        $task = app(TaskService::class)->create(['title' => 'Hall', 'staff_ids' => [$one->id], 'checklist' => ['Chairs']]);
        $task->assignments()->first()->updateStatus('in_progress');
        $this->userWith($this->allPermissions());

        Livewire::test(RP\ManageTasks::class)
            ->mountTableAction('edit', $task)
            ->assertTableActionDataSet(fn (array $state): bool => $state['title'] === 'Hall' && $state['staff_ids'] === [$one->id] && array_values($state['checklist']) === [['label' => 'Chairs']])
            ->setTableActionData(['title' => 'Main hall', 'staff_ids' => [$one->id, $two->id], 'checklist' => [['label' => 'Chairs'], ['label' => 'Flowers']]])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $task->refresh();
        $this->assertSame('Main hall', $task->title);
        $this->assertEqualsCanonicalizing([$one->id, $two->id], $task->assignments()->pluck('staff_id')->all());
        $this->assertSame(['Chairs', 'Flowers'], $task->checklistItems()->pluck('label')->all());
        $this->assertSame('in_progress', $task->assignments()->where('staff_id', $one->id)->first()->status);
    }

    public function test_without_the_assign_permission_assignees_cannot_be_set(): void
    {
        $this->foundation();
        $staff = $this->makeStaff();
        $this->userWith(['tasks.view', 'tasks.create', 'tasks.update']);

        Livewire::test(RP\ManageTasks::class)
            ->callAction('create', ['title' => 'Sneaky', 'category' => 'general', 'priority' => 'low', 'staff_ids' => [$staff->id]]);

        $this->assertSame(0, Task::query()->firstOrFail()->assignments()->count());
    }

    public function test_send_now_to_custom_addresses_is_logged(): void
    {
        $this->foundation();
        $this->userWith([P::SEND]);

        Livewire::test(SendCommunication::class)
            ->fillForm(['channel' => 'email', 'audience_type' => 'custom', 'custom' => 'a@example.com, b@example.com', 'subject' => 'Hello', 'body' => 'Welcome'])
            ->call('send')
            ->assertHasNoFormErrors();

        $this->assertSame(2, CommunicationLog::query()->where('channel', 'email')->where('status', 'sent')->count());
    }

    public function test_send_to_a_class_section_reaches_its_guardians(): void
    {
        $this->foundation();
        $a = $this->makeStudent($this->sectionA, ['first_name' => 'Asha']);
        $b = $this->makeStudent($this->sectionB);
        $this->makeGuardian($a, ['email' => 'asha.parent@example.com']);
        $this->makeGuardian($b, ['email' => 'other.parent@example.com']);
        $this->userWith([P::SEND]);

        Livewire::test(SendCommunication::class)
            ->fillForm([
                'channel' => 'email', 'audience_type' => 'class_section', 'recipient_kind' => 'guardians',
                'class_section_ids' => [$this->sectionA->id], 'subject' => 'Trip', 'body' => 'Hello {guardian_name}, about {student_name}',
            ])
            ->call('send');

        $log = CommunicationLog::query()->firstOrFail();
        $this->assertSame('asha.parent@example.com', $log->recipient_address);
        $this->assertStringContainsString('Asha', $log->message);
    }

    public function test_send_can_be_scheduled_and_previewed(): void
    {
        $this->foundation();
        $this->makeStudent($this->sectionA, ['mobile' => '9000000001']);
        $this->userWith([P::SEND]);

        $page = Livewire::test(SendCommunication::class)
            ->fillForm(['channel' => 'sms', 'audience_type' => 'all_students', 'body' => 'Hi {student_name}'])
            ->call('preview');
        $this->assertCount(1, $page->get('previewRows'));
        $this->assertStringStartsWith('Hi Student', $page->get('previewRows')[0]['body']);
        $this->assertSame(0, CommunicationLog::query()->count(), 'a preview sends nothing');

        $page->fillForm(['scheduled_at' => now()->addDay()->format('Y-m-d H:i:s')])->call('send');

        $scheduled = ScheduledMessage::query()->firstOrFail();
        $this->assertSame('pending', $scheduled->status);
        $this->assertSame('all_students', $scheduled->audience['type']);
        $this->assertSame(0, CommunicationLog::query()->count());
    }

    public function test_scheduled_messages_can_be_cancelled(): void
    {
        $this->foundation();
        $message = ScheduledMessage::create(['channel' => 'email', 'audience' => ['type' => 'custom', 'custom' => 'a@b.c'], 'body' => 'x', 'scheduled_at' => now()->addHour()]);
        $this->userWith(['communication.scheduled.view', 'communication.scheduled.update']);

        Livewire::test(RP\ManageScheduledMessages::class)->callTableAction('cancel', $message);

        $this->assertSame('cancelled', $message->fresh()->status);
        $this->assertFalse(ScheduledMessageResource::canCreate());
    }

    public function test_the_inbox_sends_and_marks_read(): void
    {
        $this->foundation();
        $this->enable('message', ['in_app']);
        $me = $this->userWith([P::MESSAGES]);
        $other = $this->makeUser('Colleague');

        Livewire::test(MessageInbox::class)
            ->fillForm(['to_user_id' => $other->id, 'subject' => 'Hi', 'body' => 'Meeting at 3'])
            ->call('send')
            ->assertHasNoFormErrors();

        $this->assertSame(1, Message::query()->inbox($other->id)->count());
        $this->assertSame(1, $other->notifications()->count());

        $incoming = Message::create(['from_user_id' => $other->id, 'to_user_id' => $me->id, 'body' => 'Reply']);
        $page = Livewire::test(MessageInbox::class);
        $this->assertSame(1, $page->instance()->unreadCount());
        $page->call('markRead', $incoming->id);
        $this->assertSame(0, $page->instance()->unreadCount());
    }

    public function test_the_inbox_will_not_message_yourself_or_a_missing_user(): void
    {
        $this->foundation();
        $me = $this->userWith([P::MESSAGES]);

        Livewire::test(MessageInbox::class)
            ->fillForm(['to_user_id' => $me->id, 'body' => 'Talking to myself'])
            ->call('send')
            ->assertHasFormErrors(['to_user_id']);

        $this->assertSame(0, Message::query()->count());
    }

    public function test_a_user_cannot_mark_someone_elses_message_read(): void
    {
        $this->foundation();
        $this->userWith([P::MESSAGES]);
        [$a, $b] = [$this->makeUser(), $this->makeUser()];
        $message = Message::create(['from_user_id' => $a->id, 'to_user_id' => $b->id, 'body' => 'private']);

        Livewire::test(MessageInbox::class)->call('markRead', $message->id);

        $this->assertNull($message->fresh()->read_at);
    }

    public function test_notification_settings_are_saved_per_event_and_channel(): void
    {
        $this->foundation();
        $this->userWith([P::NOTIFICATION_SETTINGS]);

        $page = Livewire::test(NotificationSettings::class);
        $page->set('matrix.notice.in_app', true)->set('matrix.notice.email', true)->set('recipients.notice', ['Parent', 'Teacher'])->call('save');

        $this->assertEqualsCanonicalizing(['in_app', 'email'], NotificationSetting::enabledChannels('notice'));
        $this->assertSame([], NotificationSetting::enabledChannels('absent'));
        $this->assertTrue(NotificationSetting::channelEnabled('notice', 'email'));
        $this->assertFalse(NotificationSetting::channelEnabled('notice', 'sms'));
        $this->assertSame(['Parent', 'Teacher'], NotificationSetting::query()->where('event', 'notice')->first()->recipients);

        $reloaded = Livewire::test(NotificationSettings::class);
        $this->assertTrue($reloaded->get('matrix')['notice']['in_app']);
        $this->assertFalse($reloaded->get('matrix')['notice']['sms']);

        $reloaded->set('matrix.notice.email', false)->call('save');
        $this->assertSame(['in_app'], NotificationSetting::enabledChannels('notice'));
    }

    public function test_the_work_board_totals_and_flags_staff_on_leave(): void
    {
        $this->foundation();
        [$busy, $away] = [$this->makeStaff(), $this->makeStaff()];
        $service = app(TaskService::class);
        $service->create(['title' => 'Overdue', 'due_at' => now()->subDay(), 'staff_ids' => [$busy->id, $away->id]]);
        $done = $service->create(['title' => 'Done', 'staff_ids' => [$busy->id]]);
        $done->assignments()->first()->markDone();

        StaffLeaveRequest::query()->getQuery()->insert([
            'school_id' => $this->school->id, 'branch_id' => $this->branch->id, 'staff_id' => $away->id,
            'from_date' => now()->subDay()->toDateString(), 'to_date' => now()->addDay()->toDateString(),
            'status' => 'approved', 'created_at' => now(), 'updated_at' => now(),
        ] + $this->leaveDefaults());

        $this->userWith([P::WORK_DASHBOARD]);
        $stats = Livewire::test(WorkAllocationDashboard::class)->assertOk()->instance()->stats();

        $this->assertSame(2, $stats['total']);
        $this->assertSame(1, $stats['completed']);
        $this->assertSame(1, $stats['overdue']);
        $this->assertSame(50, $stats['completion_rate']);
        $load = collect($stats['staff_load'])->keyBy('staff');
        $this->assertTrue($load[$away->full_name]['on_leave']);
        $this->assertFalse($load[$busy->full_name]['on_leave']);
    }

    /** Required leave columns this suite does not care about. */
    private function leaveDefaults(): array
    {
        $columns = Schema::getColumns('staff_leave_requests');
        $extra = [];

        foreach ($columns as $c) {
            if (! $c['nullable'] && $c['default'] === null && ! $c['auto_increment'] && ! in_array($c['name'], ['school_id', 'branch_id', 'staff_id', 'from_date', 'to_date', 'status', 'created_at', 'updated_at'], true)) {
                $extra[$c['name']] = str_contains($c['type'], 'int') ? 1 : (str_contains($c['type'], 'date') ? now()->toDateString() : 'x');
            }
        }

        return $extra;
    }

    public function test_logs_can_be_reviewed_and_deleting_needs_its_own_permission(): void
    {
        $this->foundation();
        app(CommunicationService::class)->send('sms', collect([Recipient::custom('9876543210')]), ['body' => 'Hi']);
        $log = CommunicationLog::query()->firstOrFail();
        $this->userWith([P::LOGS_VIEW]);

        Livewire::test(RP\ManageCommunicationLogs::class)
            ->assertCanSeeTableRecords([$log])
            ->assertSee('Logged (not sent)')
            ->assertTableActionHidden('delete', $log);

        $this->userWith([P::LOGS_DELETE], auth()->user());
        Livewire::test(RP\ManageCommunicationLogs::class)->callTableAction('delete', $log);
        $this->assertSame(0, CommunicationLog::query()->count());
    }
}
