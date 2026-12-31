<?php

namespace Classivo\Communication\Tests\Feature;

use Classivo\Communication\Filament\Guardian\Pages as G;
use Classivo\Communication\Filament\Resources\Pages\ManageNotices;
use Classivo\Communication\Filament\Student\Pages as S;
use Classivo\Communication\Filament\Teacher\Pages as T;
use Classivo\Communication\Models\CommunicationLog;
use Classivo\Communication\Models\Diary;
use Classivo\Communication\Models\DiaryAcknowledgement;
use Classivo\Communication\Models\FeedbackCampaign;
use Classivo\Communication\Models\FeedbackSubmission;
use Classivo\Communication\Models\Homework;
use Classivo\Communication\Models\Notice;
use Classivo\Communication\Models\ParentTeacherMeeting;
use Classivo\Communication\Services\FeedbackService;
use Classivo\Communication\Services\TaskService;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Tests\TestCase;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PanelPagesTest extends TestCase
{
    // ----------------------------------------------------------------- teacher

    public function test_teacher_notice_board_shows_only_what_is_addressed_to_them(): void
    {
        $this->foundation();
        [$teacher] = $this->makeTeacher($this->sectionA);
        $mine = Notice::create(['title' => 'For teachers', 'is_published' => true, 'audience' => ['roles' => ['Teacher']]]);
        $everyone = Notice::create(['title' => 'Everyone', 'is_published' => true]);
        $parents = Notice::create(['title' => 'Parents only', 'is_published' => true, 'audience' => ['roles' => ['Parent / Guardian']]]);
        $draft = Notice::create(['title' => 'Draft', 'is_published' => false]);
        $otherSection = Notice::create(['title' => 'Grade B', 'is_published' => true, 'audience' => ['class_section_ids' => [$this->sectionB->id]]]);
        $this->userWith([P::PANEL_TEACHER], $teacher);

        Livewire::test(T\Notices::class)
            ->assertCanSeeTableRecords([$mine, $everyone])
            ->assertCanNotSeeTableRecords([$parents, $draft, $otherSection]);
    }

    public function test_a_teacher_sends_a_notice_only_to_their_own_class(): void
    {
        $this->foundation();
        $this->enable('notice', ['in_app']);
        [$teacher] = $this->makeTeacher($this->sectionA);
        $parentUser = $this->makeUser('Parent A');
        $this->makeGuardian($this->makeStudent($this->sectionA), ['user_id' => $parentUser->id]);
        $otherParent = $this->makeUser('Parent B');
        $this->makeGuardian($this->makeStudent($this->sectionB), ['user_id' => $otherParent->id]);
        $this->userWith([P::PANEL_TEACHER, 'communication.notices.create'], $teacher);

        Livewire::test(T\Notices::class)
            ->callAction(TestAction::make('sendNotice')->table(), [
                'title' => 'Bring a pencil', 'body' => 'Tomorrow', 'class_section_ids' => [$this->sectionA->id], 'roles' => ['Parent / Guardian'],
            ])
            ->assertHasNoFormErrors();

        $notice = Notice::query()->where('title', 'Bring a pencil')->firstOrFail();
        $this->assertSame($teacher->id, $notice->created_by);
        $this->assertSame(1, $parentUser->notifications()->count());
        $this->assertSame(0, $otherParent->notifications()->count());
        $this->assertSame(0, $teacher->notifications()->count(), 'the author is not told about their own notice');
    }

    public function test_a_teacher_cannot_address_a_class_they_do_not_teach(): void
    {
        $this->foundation();
        [$teacher] = $this->makeTeacher($this->sectionA);
        $subject = $this->makeSubject();
        $this->userWith([P::PANEL_TEACHER, 'communication.notices.create', 'homework.create', 'diary.create'], $teacher);

        // Whether the form rejects the section or the action's own guard answers 403, nothing is written.
        $attempt = function (string $page, string $action, array $data): void {
            try {
                Livewire::test($page)->callAction(TestAction::make($action)->table(), $data);
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        };

        $attempt(T\Notices::class, 'sendNotice', ['title' => 'Sneaky', 'body' => 'x', 'class_section_ids' => [$this->sectionB->id], 'roles' => ['Student']]);
        $attempt(T\Homework::class, 'assign', ['title' => 'Not mine', 'class_section_id' => $this->sectionB->id, 'subject_id' => $subject->id, 'submission_date' => now()->addDay()->toDateString()]);
        $attempt(T\MyDiary::class, 'write', ['title' => 'Not mine', 'class_section_id' => $this->sectionB->id, 'date' => now()->toDateString(), 'type' => 'classwork']);

        $this->assertSame(0, Notice::query()->count(), 'no notice');
        $this->assertSame(0, Homework::query()->count(), 'no homework');
        $this->assertSame(0, Diary::query()->count(), 'no diary entry');
    }

    public function test_sending_a_notice_needs_the_create_permission(): void
    {
        $this->foundation();
        [$teacher] = $this->makeTeacher($this->sectionA);
        $this->userWith([P::PANEL_TEACHER], $teacher);

        Livewire::test(T\Notices::class)->assertActionHidden(TestAction::make('sendNotice')->table());
        Livewire::test(T\Homework::class)->assertActionHidden(TestAction::make('assign')->table());
        Livewire::test(T\MyDiary::class)->assertActionHidden(TestAction::make('write')->table());
    }

    public function test_a_teacher_assigns_homework_and_evaluates_the_submissions(): void
    {
        $this->foundation();
        [$teacher] = $this->makeTeacher($this->sectionA);
        $this->makeStudent($this->sectionA);
        $subject = $this->makeSubject();
        $this->userWith([P::PANEL_TEACHER, 'homework.create', P::HOMEWORK_EVALUATE], $teacher);

        Livewire::test(T\Homework::class)
            ->callAction(TestAction::make('assign')->table(), [
                'title' => 'Fractions', 'class_section_id' => $this->sectionA->id, 'subject_id' => $subject->id,
                'submission_date' => now()->addDays(3)->toDateString(), 'max_marks' => 10,
            ])
            ->assertHasNoFormErrors();

        $homework = Homework::query()->firstOrFail();
        $this->assertSame($teacher->id, $homework->created_by);
        $this->assertSame(1, $homework->submissions()->count());

        $submission = $homework->submissions()->first();
        $submission->submit('Answers');

        Livewire::test(T\Homework::class)->assertCanSeeTableRecords([$homework]);
        Livewire::test(T\HomeworkSubmissions::class)
            ->assertCanSeeTableRecords([$submission])
            ->callTableAction('evaluate', $submission, ['marks' => 8, 'remarks' => 'Good'])
            ->assertHasNoTableActionErrors();

        $this->assertSame('evaluated', $submission->fresh()->status);
    }

    public function test_a_teacher_does_not_see_homework_of_other_classes(): void
    {
        $this->foundation();
        [$teacher] = $this->makeTeacher($this->sectionA);
        $this->makeStudent($this->sectionB);
        $foreign = Homework::create(['class_section_id' => $this->sectionB->id, 'subject_id' => $this->makeSubject()->id, 'title' => 'Other class', 'homework_date' => '2026-12-01', 'submission_date' => '2026-12-05']);
        $foreignSubmission = $foreign->submissions()->first();
        $this->userWith([P::PANEL_TEACHER, P::HOMEWORK_EVALUATE], $teacher);

        Livewire::test(T\Homework::class)->assertCanNotSeeTableRecords([$foreign]);
        Livewire::test(T\HomeworkSubmissions::class)->assertCanNotSeeTableRecords([$foreignSubmission]);
    }

    public function test_my_tasks_shows_only_my_assignments_and_i_can_progress_them(): void
    {
        $this->foundation();
        [$teacher, $staff] = $this->makeTeacher($this->sectionA);
        $colleague = $this->makeStaff();
        $task = app(TaskService::class)->create(['title' => 'Invigilate', 'staff_ids' => [$staff->id, $colleague->id]]);
        $mine = $task->assignments()->where('staff_id', $staff->id)->first();
        $theirs = $task->assignments()->where('staff_id', $colleague->id)->first();
        $this->userWith([P::PANEL_TEACHER], $teacher);

        $page = Livewire::test(T\MyTasks::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$theirs]);

        $page->callTableAction('start', $mine);
        $this->assertSame('in_progress', $mine->fresh()->status);

        $page->callTableAction('submit', $mine, ['remarks' => 'Halfway']);
        $this->assertSame('submitted', $mine->fresh()->status);
        $this->assertSame('Halfway', $mine->fresh()->remarks);

        $page->callTableAction('done', $mine);
        $this->assertSame('completed', $mine->fresh()->status);
        $this->assertSame('submitted', $theirs->fresh()->status === 'assigned' ? 'submitted' : 'x', 'a colleague assignment is untouched');
        $this->assertSame('assigned', $theirs->fresh()->status);
        $this->assertSame('in_progress', $task->fresh()->status);
    }

    public function test_a_teacher_sees_and_answers_feedback_about_themselves_only(): void
    {
        $this->foundation();
        [$teacher, $staff] = $this->makeTeacher($this->sectionA);
        [, $other] = $this->makeTeacher($this->sectionB);
        $parent = $this->makeUser('Parent');
        $service = app(FeedbackService::class);
        $about = $service->submit(['subject_type' => 'teacher', 'subject_id' => $staff->id, 'submitted_by' => $parent->id, 'message' => 'Great teacher']);
        $hidden = $this->makeUser('Hidden Person');
        $anonymous = $service->submit(['subject_type' => 'teacher', 'subject_id' => $staff->id, 'submitted_by' => $hidden->id, 'is_anonymous' => true]);
        $aboutOther = $service->submit(['subject_type' => 'teacher', 'subject_id' => $other->id, 'submitted_by' => $parent->id]);
        $this->userWith([P::PANEL_TEACHER, P::FEEDBACK_SUBMISSIONS_REPLY], $teacher);

        Livewire::test(T\MyFeedback::class)
            ->assertCanSeeTableRecords([$about, $anonymous])
            ->assertCanNotSeeTableRecords([$aboutOther])
            ->assertSee('Anonymous')
            ->assertSee('Parent')
            ->assertDontSee('Hidden Person')
            ->callTableAction('reply', $about, ['message' => 'Thank you']);

        $reply = $about->replies()->firstOrFail();
        $this->assertSame('teacher', $reply->author_role);
        $this->assertSame($teacher->id, $reply->author_id);
    }

    public function test_a_teacher_writes_publishes_and_chases_a_diary_entry(): void
    {
        $this->foundation();
        [$teacher] = $this->makeTeacher($this->sectionA);
        $student = $this->makeStudent($this->sectionA);
        $this->makeGuardian($student, ['email' => 'parent@example.com']);
        $this->userWith([P::PANEL_TEACHER, 'diary.create', P::DIARY_PUBLISH, P::DIARY_REMIND], $teacher);

        Livewire::test(T\MyDiary::class)
            ->callAction(TestAction::make('write')->table(), [
                'type' => 'remark', 'title' => 'Forgot the project', 'date' => now()->toDateString(),
                'class_section_id' => $this->sectionA->id, 'requires_acknowledgement' => true,
            ])
            ->assertHasNoFormErrors();

        $diary = Diary::query()->firstOrFail();
        $this->assertSame($teacher->id, $diary->created_by);
        $this->assertFalse($diary->isPublished());

        $page = Livewire::test(T\MyDiary::class)->assertTableActionHidden('remind', $diary)->callTableAction('publish', $diary);
        $this->assertTrue($diary->fresh()->isPublished());

        $page->callTableAction('remind', $diary);
        $this->assertSame(1, CommunicationLog::query()->where('event', 'diary_reminder')->count());
    }

    public function test_a_teacher_answers_meeting_requests_addressed_to_them(): void
    {
        $this->foundation();
        [$teacher, $staff] = $this->makeTeacher($this->sectionA);
        [, $other] = $this->makeTeacher($this->sectionB);
        $student = $this->makeStudent($this->sectionA);
        $mine = ParentTeacherMeeting::create(['staff_id' => $staff->id, 'student_id' => $student->id, 'scheduled_at' => '2026-12-10 10:00:00']);
        $theirs = ParentTeacherMeeting::create(['staff_id' => $other->id, 'student_id' => $student->id, 'scheduled_at' => '2026-12-10 11:00:00']);
        $this->userWith([P::PANEL_TEACHER, P::PTM_RESPOND], $teacher);

        $page = Livewire::test(T\Meetings::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$theirs]);
        $page->callTableAction('confirm', $mine, ['note' => 'See you', 'scheduled_at' => '2026-12-10 12:00:00']);

        $this->assertSame('confirmed', $mine->fresh()->status);
        $this->assertSame('2026-12-10 12:00:00', $mine->fresh()->scheduled_at->format('Y-m-d H:i:s'));
        $this->assertSame('requested', $theirs->fresh()->status);
    }

    // ----------------------------------------------------------------- student

    public function test_student_notice_board(): void
    {
        $this->foundation();
        $user = $this->makeUser('Student');
        $student = $this->makeStudent($this->sectionA, ['user_id' => $user->id]);
        $own = Notice::create(['title' => 'Grade A', 'is_published' => true, 'audience' => ['roles' => ['Student'], 'class_section_ids' => [$this->sectionA->id]]]);
        $school = Notice::create(['title' => 'School', 'is_published' => true]);
        $teachers = Notice::create(['title' => 'Staff room', 'is_published' => true, 'audience' => ['roles' => ['Teacher']]]);
        $other = Notice::create(['title' => 'Grade B', 'is_published' => true, 'audience' => ['class_section_ids' => [$this->sectionB->id]]]);
        $this->userWith([P::PANEL_STUDENT], $user);

        Livewire::test(S\Notices::class)->assertCanSeeTableRecords([$own, $school])->assertCanNotSeeTableRecords([$teachers, $other]);
    }

    public function test_a_student_hands_in_their_own_homework_once(): void
    {
        $this->foundation();
        $user = $this->makeUser('Student');
        $student = $this->makeStudent($this->sectionA, ['user_id' => $user->id]);
        $classmate = $this->makeStudent($this->sectionA);
        $homework = Homework::create(['class_section_id' => $this->sectionA->id, 'subject_id' => $this->makeSubject()->id, 'title' => 'Essay', 'homework_date' => now()->toDateString(), 'submission_date' => now()->addDays(2)->toDateString()]);
        $draft = Homework::create(['class_section_id' => $this->sectionA->id, 'subject_id' => $this->makeSubject('Art')->id, 'title' => 'Hidden draft', 'homework_date' => now()->toDateString(), 'submission_date' => now()->addDays(2)->toDateString(), 'status' => 'draft']);
        $mine = $homework->submissions()->where('student_id', $student->id)->first();
        $theirs = $homework->submissions()->where('student_id', $classmate->id)->first();
        $this->userWith([P::PANEL_STUDENT], $user);

        $page = Livewire::test(S\Homework::class)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$theirs, $draft->submissions()->where('student_id', $student->id)->first()]);

        $page->callTableAction('submit', $mine, ['content' => 'My essay'])->assertHasNoTableActionErrors();
        $this->assertSame('submitted', $mine->fresh()->status);
        $this->assertSame('My essay', $mine->fresh()->content);
        $this->assertSame('pending', $theirs->fresh()->status);

        $page->assertTableActionHidden('submit', $mine);
    }

    public function test_a_student_cannot_hand_in_after_the_homework_is_closed(): void
    {
        $this->foundation();
        $user = $this->makeUser('Student');
        $student = $this->makeStudent($this->sectionA, ['user_id' => $user->id]);
        $homework = Homework::create(['class_section_id' => $this->sectionA->id, 'subject_id' => $this->makeSubject()->id, 'title' => 'Closed', 'homework_date' => '2026-12-01', 'submission_date' => '2026-12-05', 'status' => 'closed']);
        $submission = $homework->submissions()->first();
        $this->userWith([P::PANEL_STUDENT], $user);

        Livewire::test(S\Homework::class)->assertCanSeeTableRecords([$submission])->assertTableActionHidden('submit', $submission);
    }

    public function test_a_student_gives_feedback_and_follows_the_thread(): void
    {
        $this->foundation();
        [, $staff] = $this->makeTeacher($this->sectionA);
        [, $otherStaff] = $this->makeTeacher($this->sectionB);
        $user = $this->makeUser('Student');
        $this->makeStudent($this->sectionA, ['user_id' => $user->id]);
        $this->userWith([P::PANEL_STUDENT, P::FEEDBACK_SUBMIT], $user);

        // Only the teachers of their own class can be rated.
        Livewire::test(S\MyFeedback::class)
            ->callAction(TestAction::make('giveFeedback')->table(), ['subject_type' => 'teacher', 'teacher_id' => $otherStaff->id, 'category' => 'academic', 'overall_rating' => 4])
            ->assertHasFormErrors(['teacher_id']);

        Livewire::test(S\MyFeedback::class)
            ->callAction(TestAction::make('giveFeedback')->table(), ['subject_type' => 'teacher', 'teacher_id' => $staff->id, 'category' => 'academic', 'overall_rating' => 4, 'message' => 'Explains well'])
            ->assertHasNoFormErrors();

        $submission = FeedbackSubmission::query()->firstOrFail();
        $this->assertSame('student', $submission->submitter_type);
        $this->assertSame($user->id, $submission->submitted_by);
        $this->assertSame($staff->id, $submission->subject_id);

        $submission->reply($this->makeUser('Office')->id, 'Thanks for telling us', 'admin');
        $page = Livewire::test(S\MyFeedback::class)->assertCanSeeTableRecords([$submission]);
        $page->callTableAction('thread', $submission, ['message' => 'You are welcome']);

        $this->assertSame(2, $submission->replies()->count());
        $this->assertSame('student', $submission->replies()->latest('id')->first()->author_role);
    }

    public function test_giving_feedback_needs_the_submit_permission(): void
    {
        $this->foundation();
        $user = $this->makeUser('Student');
        $this->makeStudent($this->sectionA, ['user_id' => $user->id]);
        $this->userWith([P::PANEL_STUDENT], $user);

        Livewire::test(S\MyFeedback::class)->assertActionHidden(TestAction::make('giveFeedback')->table());
    }

    public function test_a_student_only_sees_their_own_feedback(): void
    {
        $this->foundation();
        $user = $this->makeUser('Student');
        $this->makeStudent($this->sectionA, ['user_id' => $user->id]);
        $service = app(FeedbackService::class);
        $mine = $service->submit(['submitted_by' => $user->id, 'message' => 'mine']);
        $theirs = $service->submit(['submitted_by' => $this->makeUser()->id, 'message' => 'theirs']);
        $this->userWith([P::PANEL_STUDENT], $user);

        Livewire::test(S\MyFeedback::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$theirs]);
    }

    public function test_a_student_answers_an_open_survey(): void
    {
        $this->foundation();
        $user = $this->makeUser('Student');
        $this->makeStudent($this->sectionA, ['user_id' => $user->id]);
        $campaign = FeedbackCampaign::create(['title' => 'Canteen survey', 'audience' => 'students', 'status' => 'open']);
        $question = $campaign->questions()->create(['label' => 'Food quality', 'type' => 'rating']);
        $parentsOnly = FeedbackCampaign::create(['title' => 'Parents survey', 'audience' => 'parents', 'status' => 'open']);
        $this->userWith([P::PANEL_STUDENT, P::FEEDBACK_SUBMIT], $user);

        Livewire::test(S\MyFeedback::class)
            ->callAction(TestAction::make('answerSurvey')->table(), ['feedback_campaign_id' => $campaign->id, 'answers' => [$question->id => 4], 'overall_rating' => 5])
            ->assertHasNoFormErrors();

        $submission = FeedbackSubmission::query()->firstOrFail();
        $this->assertSame($campaign->id, $submission->feedback_campaign_id);
        $this->assertSame(4, $submission->answers()->first()->rating);

        Livewire::test(S\MyFeedback::class)
            ->callAction(TestAction::make('answerSurvey')->table(), ['feedback_campaign_id' => $parentsOnly->id])
            ->assertHasFormErrors(['feedback_campaign_id']);
    }

    public function test_a_student_reads_and_signs_their_diary(): void
    {
        $this->foundation();
        $user = $this->makeUser('Senior');
        $student = $this->makeStudent($this->sectionA, ['user_id' => $user->id]);
        $own = Diary::create(['title' => 'Sign me', 'class_section_id' => $this->sectionA->id, 'requires_acknowledgement' => true, 'published_at' => now()]);
        $draft = Diary::create(['title' => 'Draft', 'class_section_id' => $this->sectionA->id]);
        $other = Diary::create(['title' => 'Other class', 'class_section_id' => $this->sectionB->id, 'published_at' => now()]);
        $this->userWith([P::PANEL_STUDENT], $user);

        $page = Livewire::test(S\MyDiary::class)->assertCanSeeTableRecords([$own])->assertCanNotSeeTableRecords([$draft, $other]);
        $page->callTableAction('acknowledge', $own, ['remark' => 'Seen']);

        $ack = DiaryAcknowledgement::query()->firstOrFail();
        $this->assertSame($user->id, $ack->user_id);
        $this->assertSame($student->id, $ack->student_id);
        $this->assertTrue($ack->isAcknowledged());
        $this->assertSame('Seen', $ack->parent_remark);

        $page->assertTableActionHidden('acknowledge', $own);
    }

    // ---------------------------------------------------------------- guardian

    public function test_a_guardian_sees_the_notices_for_all_their_children(): void
    {
        $this->foundation();
        $user = $this->makeUser('Parent');
        $first = $this->makeStudent($this->sectionA);
        $second = $this->makeStudent($this->sectionB);
        $guardian = $this->makeGuardian($first, ['user_id' => $user->id]);
        $guardian->students()->attach($second->id, ['is_primary' => false, 'relation' => 'father']);
        $a = Notice::create(['title' => 'Grade A parents', 'is_published' => true, 'audience' => ['roles' => ['Parent / Guardian'], 'class_section_ids' => [$this->sectionA->id]]]);
        $b = Notice::create(['title' => 'Grade B parents', 'is_published' => true, 'audience' => ['roles' => ['Parent / Guardian'], 'class_section_ids' => [$this->sectionB->id]]]);
        $students = Notice::create(['title' => 'Students only', 'is_published' => true, 'audience' => ['roles' => ['Student']]]);
        $this->userWith([P::PANEL_GUARDIAN], $user);

        Livewire::test(G\Notices::class)->assertCanSeeTableRecords([$a, $b])->assertCanNotSeeTableRecords([$students]);
    }

    public function test_a_guardian_sees_only_their_childrens_homework_read_only(): void
    {
        $this->foundation();
        $user = $this->makeUser('Parent');
        $child = $this->makeStudent($this->sectionA);
        $this->makeGuardian($child, ['user_id' => $user->id]);
        $stranger = $this->makeStudent($this->sectionA);
        $homework = Homework::create(['class_section_id' => $this->sectionA->id, 'subject_id' => $this->makeSubject()->id, 'title' => 'Poem', 'homework_date' => '2026-12-01', 'submission_date' => '2026-12-05']);
        $mine = $homework->submissions()->where('student_id', $child->id)->first();
        $theirs = $homework->submissions()->where('student_id', $stranger->id)->first();
        $this->userWith([P::PANEL_GUARDIAN], $user);

        Livewire::test(G\ChildHomework::class)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$theirs])
            ->assertTableActionDoesNotExist('submit');
    }

    public function test_a_guardian_acknowledges_the_diary_for_their_child_only(): void
    {
        $this->foundation();
        $user = $this->makeUser('Parent');
        $child = $this->makeStudent($this->sectionA);
        $this->makeGuardian($child, ['user_id' => $user->id]);
        $private = Diary::create(['title' => 'About my child', 'student_id' => $child->id, 'requires_acknowledgement' => true, 'published_at' => now()]);
        $classwide = Diary::create(['title' => 'Class note', 'class_section_id' => $this->sectionA->id, 'requires_acknowledgement' => true, 'published_at' => now()]);
        $siblingNote = Diary::create(['title' => 'About another child', 'student_id' => $this->makeStudent($this->sectionA)->id, 'published_at' => now()]);
        $unpublished = Diary::create(['title' => 'Not sent', 'class_section_id' => $this->sectionA->id]);
        $this->userWith([P::PANEL_GUARDIAN], $user);

        $page = Livewire::test(G\ChildDiary::class)
            ->assertCanSeeTableRecords([$private, $classwide])
            ->assertCanNotSeeTableRecords([$siblingNote, $unpublished]);

        $page->callTableAction('acknowledge', $private, ['remark' => 'Will talk to him']);

        $ack = DiaryAcknowledgement::query()->where('diary_id', $private->id)->firstOrFail();
        $this->assertSame($child->id, $ack->student_id);
        $this->assertSame($user->id, $ack->user_id);

        $page->callTableAction('acknowledge', $classwide);
        $this->assertSame(2, DiaryAcknowledgement::query()->count());
        $page->assertTableActionHidden('acknowledge', $private);
    }

    public function test_a_guardian_gives_feedback_as_a_parent(): void
    {
        $this->foundation();
        [, $staff] = $this->makeTeacher($this->sectionA);
        $user = $this->makeUser('Parent');
        $child = $this->makeStudent($this->sectionA);
        $guardian = $this->makeGuardian($child, ['user_id' => $user->id]);
        $this->userWith([P::PANEL_GUARDIAN, P::FEEDBACK_SUBMIT], $user);

        Livewire::test(G\ChildFeedback::class)
            ->callAction(TestAction::make('giveFeedback')->table(), ['subject_type' => 'teacher', 'teacher_id' => $staff->id, 'category' => 'behavioural', 'overall_rating' => 5])
            ->assertHasNoFormErrors();

        $submission = FeedbackSubmission::query()->firstOrFail();
        $this->assertSame('parent', $submission->submitter_type);
        $this->assertSame($guardian->id, $submission->submitter_id);
    }

    public function test_a_guardian_requests_a_meeting_for_their_own_child_with_their_childs_teacher(): void
    {
        $this->foundation();
        [, $staff] = $this->makeTeacher($this->sectionA);
        [, $otherStaff] = $this->makeTeacher($this->sectionB);
        $user = $this->makeUser('Parent');
        $child = $this->makeStudent($this->sectionA);
        $this->makeGuardian($child, ['user_id' => $user->id]);
        $stranger = $this->makeStudent($this->sectionA);
        $this->userWith([P::PANEL_GUARDIAN, P::PTM_REQUEST], $user);
        $when = now()->addDays(3)->format('Y-m-d H:i:s');

        // A child that is not theirs, or a teacher that does not teach them, fails validation.
        Livewire::test(G\Meetings::class)
            ->callAction(TestAction::make('request')->table(), ['student_id' => $stranger->id, 'staff_id' => $staff->id, 'scheduled_at' => $when])
            ->assertHasFormErrors(['student_id']);
        Livewire::test(G\Meetings::class)
            ->callAction(TestAction::make('request')->table(), ['student_id' => $child->id, 'staff_id' => $otherStaff->id, 'scheduled_at' => $when])
            ->assertHasFormErrors(['staff_id']);

        Livewire::test(G\Meetings::class)
            ->callAction(TestAction::make('request')->table(), ['student_id' => $child->id, 'staff_id' => $staff->id, 'scheduled_at' => $when, 'note' => 'Marks in maths'])
            ->assertHasNoFormErrors();

        $meeting = ParentTeacherMeeting::query()->firstOrFail();
        $this->assertSame('requested', $meeting->status);
        $this->assertSame($user->id, $meeting->requested_by);

        Livewire::test(G\Meetings::class)->assertCanSeeTableRecords([$meeting]);
    }

    public function test_a_guardian_only_sees_their_own_meeting_requests(): void
    {
        $this->foundation();
        [, $staff] = $this->makeTeacher($this->sectionA);
        $user = $this->makeUser('Parent');
        $child = $this->makeStudent($this->sectionA);
        $this->makeGuardian($child, ['user_id' => $user->id]);
        $mine = ParentTeacherMeeting::create(['staff_id' => $staff->id, 'student_id' => $child->id, 'requested_by' => $user->id, 'scheduled_at' => '2026-12-10 10:00:00']);
        $others = ParentTeacherMeeting::create(['staff_id' => $staff->id, 'student_id' => $child->id, 'requested_by' => $this->makeUser()->id, 'scheduled_at' => '2026-12-10 11:00:00']);
        $this->userWith([P::PANEL_GUARDIAN, P::PTM_REQUEST], $user);

        Livewire::test(G\Meetings::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$others]);
    }

    public function test_a_user_who_is_not_a_student_or_guardian_sees_empty_pages_not_errors(): void
    {
        $this->foundation();
        $this->userWith([P::PANEL_STUDENT, P::PANEL_GUARDIAN, P::PANEL_TEACHER]);
        Diary::create(['title' => 'Circular', 'published_at' => now()]);

        foreach ([S\Homework::class, S\MyFeedback::class, G\ChildHomework::class, G\ChildFeedback::class, G\Meetings::class, T\MyTasks::class, T\Meetings::class, T\MyFeedback::class, T\Homework::class, T\HomeworkSubmissions::class] as $page) {
            Livewire::test($page)->assertOk()->assertCountTableRecords(0);
        }
    }

    public function test_admin_resources_deny_filaments_built_in_actions_without_permission(): void
    {
        $this->foundation();
        $notice = Notice::create(['title' => 'Locked']);
        $this->userWith(['communication.notices.view']);

        Livewire::test(ManageNotices::class)
            ->assertTableActionHidden('delete', $notice)
            ->assertTableActionHidden('edit', $notice)
            ->assertActionHidden('create');

        $this->userWith(['communication.notices.delete'], auth()->user());
        Livewire::test(ManageNotices::class)->assertTableActionVisible('delete', $notice);
    }
}
