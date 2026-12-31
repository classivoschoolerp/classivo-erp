<?php

namespace Classivo\Communication\Tests\Feature;

use Classivo\Communication\Filament\Pages\FeedbackReports;
use Classivo\Communication\Filament\Pages\HomeworkReport;
use Classivo\Communication\Models\CommunicationLog;
use Classivo\Communication\Models\FeedbackCampaign;
use Classivo\Communication\Models\Homework;
use Classivo\Communication\Models\Notice;
use Classivo\Communication\Models\NotificationSetting;
use Classivo\Communication\Services\CommunicationService;
use Classivo\Communication\Services\FeedbackService;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\TimetableLookup;
use Classivo\Communication\Tests\TestCase;
use Classivo\Core\Models\ClassSection;
use Classivo\Core\Models\School;
use Classivo\Students\Models\Attendance;
use Classivo\Timetable\Models\Timetable;
use Classivo\Timetable\Models\TimetablePeriod;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

class SweepsReportsTimetableTest extends TestCase
{
    // ---------------------------------------------------------------- birthdays

    public function test_birthday_wishes_go_to_todays_birthdays_only(): void
    {
        $this->foundation();
        $this->enable('birthday', ['in_app']);
        $studentUser = $this->makeUser('Birthday kid');
        $this->makeStudent($this->sectionA, ['user_id' => $studentUser->id, 'date_of_birth' => now()->subYears(9)->toDateString()]);
        $otherUser = $this->makeUser('Not today');
        $this->makeStudent($this->sectionA, ['user_id' => $otherUser->id, 'date_of_birth' => now()->subYears(9)->addDays(3)->toDateString()]);
        $teacherUser = $this->makeUser('Teacher');
        $this->makeStaff($teacherUser, ['date_of_birth' => now()->subYears(30)->toDateString()]);

        $this->artisan('communication:birthday-wishes')->assertSuccessful();

        $this->assertSame(1, $studentUser->notifications()->count());
        $this->assertStringContainsString('Happy birthday', $studentUser->notifications()->first()->data['body']);
        $this->assertSame(0, $otherUser->notifications()->count());
        $this->assertSame(1, $teacherUser->notifications()->count());
    }

    public function test_birthday_wishes_do_nothing_when_nobody_enabled_them(): void
    {
        $this->foundation();
        $user = $this->makeUser();
        $this->makeStudent($this->sectionA, ['user_id' => $user->id, 'date_of_birth' => now()->subYears(9)->toDateString()]);

        $this->artisan('communication:birthday-wishes')->expectsOutputToContain('disabled')->assertSuccessful();

        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_birthday_wishes_respect_each_schools_own_setting(): void
    {
        $this->foundation();
        $other = School::create(['name' => 'Other', 'code' => 'OTH', 'status' => true]);
        NotificationSetting::create(['school_id' => $other->id, 'event' => 'birthday', 'channel' => 'in_app', 'is_enabled' => true]);
        $user = $this->makeUser();
        $this->makeStudent($this->sectionA, ['user_id' => $user->id, 'date_of_birth' => now()->subYears(9)->toDateString()]);

        $this->artisan('communication:birthday-wishes')->assertSuccessful();

        $this->assertSame(0, $user->notifications()->count(), 'this school never switched birthdays on');
    }

    // ----------------------------------------------------------- low attendance

    private function mark(int $studentId, string $status, int $daysAgo): void
    {
        Attendance::create(['student_id' => $studentId, 'class_section_id' => $this->sectionA->id, 'date' => now()->subDays($daysAgo)->toDateString(), 'status' => $status]);
    }

    public function test_low_attendance_alerts_the_student_and_guardian_below_the_threshold(): void
    {
        $this->foundation();
        $this->enable('low_attendance', ['in_app', 'email']);
        $kidUser = $this->makeUser('Kid');
        $low = $this->makeStudent($this->sectionA, ['user_id' => $kidUser->id, 'email' => 'kid@example.com']);
        $guardianUser = $this->makeUser('Guardian');
        $this->makeGuardian($low, ['user_id' => $guardianUser->id, 'email' => 'guardian@example.com']);
        $fine = $this->makeStudent($this->sectionA, ['user_id' => $this->makeUser()->id]);
        $empty = $this->makeStudent($this->sectionA, ['user_id' => ($emptyUser = $this->makeUser())->id]);

        foreach (range(1, 4) as $d) {
            $this->mark($low->id, $d <= 1 ? 'present' : 'absent', $d);
            $this->mark($fine->id, 'present', $d);
        }

        $this->artisan('communication:low-attendance', ['--threshold' => 75, '--days' => 30])->expectsOutputToContain('1 student')->assertSuccessful();

        $this->assertSame(1, $kidUser->notifications()->count());
        $this->assertSame(1, $guardianUser->notifications()->count());
        $this->assertStringContainsString('25', $guardianUser->notifications()->first()->data['body']);
        $this->assertSame(['guardian@example.com', 'kid@example.com'], CommunicationLog::query()->where('channel', 'email')->orderBy('recipient_address')->pluck('recipient_address')->all());
        $this->assertSame(0, $emptyUser->notifications()->count(), 'no countable days means no alert');
    }

    public function test_low_attendance_honours_threshold_window_and_settings(): void
    {
        $this->foundation();
        $user = $this->makeUser();
        $student = $this->makeStudent($this->sectionA, ['user_id' => $user->id]);
        $this->mark($student->id, 'absent', 2);
        $this->mark($student->id, 'present', 3);
        $this->mark($student->id, 'absent', 60);

        $this->artisan('communication:low-attendance')->expectsOutputToContain('disabled')->assertSuccessful();
        $this->assertSame(0, $user->notifications()->count());

        $this->enable('low_attendance', ['in_app']);
        $this->artisan('communication:low-attendance', ['--threshold' => 40])->assertSuccessful();
        $this->assertSame(0, $user->notifications()->count(), '50% is above a 40% threshold');

        $this->artisan('communication:low-attendance', ['--threshold' => 60, '--days' => 30])->assertSuccessful();
        $this->assertSame(1, $user->notifications()->count());
    }

    // ------------------------------------------------------------------ reports

    public function test_reports_need_their_own_permissions(): void
    {
        $this->foundation();
        $this->userWith(['homework.view', 'feedback.submissions.view']);

        $this->assertFalse(HomeworkReport::canAccess());
        $this->assertFalse(FeedbackReports::canAccess());
        Livewire::test(HomeworkReport::class)->assertForbidden();
        Livewire::test(FeedbackReports::class)->assertForbidden();

        $this->userWith([P::HOMEWORK_REPORT, P::FEEDBACK_REPORTS], auth()->user());
        Livewire::test(HomeworkReport::class)->assertOk();
        Livewire::test(FeedbackReports::class)->assertOk();
    }

    public function test_the_homework_report_counts_per_homework_and_per_student(): void
    {
        $this->foundation();
        $one = $this->makeStudent($this->sectionA, ['first_name' => 'Asha']);
        $two = $this->makeStudent($this->sectionA, ['first_name' => 'Bala']);
        $this->makeStudent($this->sectionB);
        $maths = $this->makeSubject('Maths');
        $art = $this->makeSubject('Art');
        $make = fn ($title, $subject, $date) => Homework::create(['class_section_id' => $this->sectionA->id, 'subject_id' => $subject->id, 'title' => $title, 'homework_date' => $date, 'submission_date' => $date, 'max_marks' => 10]);
        $h1 = $make('Fractions', $maths, now()->toDateString());
        $h2 = $make('Drawing', $art, now()->toDateString());
        $make('Old', $maths, now()->subMonths(3)->toDateString());

        $h1->submissions()->where('student_id', $one->id)->first()->submit('x');
        $h1->submissions()->where('student_id', $one->id)->first()->evaluate(8);
        $h2->submissions()->where('student_id', $one->id)->first()->submit('y');
        $h2->submissions()->where('student_id', $one->id)->first()->evaluate(6);
        $this->userWith([P::HOMEWORK_REPORT]);

        $page = Livewire::test(HomeworkReport::class)
            ->set('data.from', now()->startOfMonth()->toDateString())->set('data.until', now()->endOfMonth()->toDateString());
        $summary = $page->instance()->homeworkSummary()->keyBy('title');

        $this->assertSame(['Drawing', 'Fractions'], $summary->keys()->sort()->values()->all());
        $this->assertSame(['total' => 2, 'handed_in' => 1, 'pending' => 1, 'evaluated' => 1, 'percent' => 50], collect($summary['Fractions'])->only(['total', 'handed_in', 'pending', 'evaluated', 'percent'])->all());
        $this->assertCount(0, $page->instance()->studentSummary(), 'needs a class section');

        $page->set('data.class_section_id', $this->sectionA->id)->set('data.subject_id', $maths->id);
        $this->assertSame(['Fractions'], $page->instance()->homeworkSummary()->pluck('title')->all());

        $page->set('data.subject_id', null);
        $students = $page->instance()->studentSummary()->keyBy('student');
        $asha = $students->first(fn ($r) => str_starts_with($r['student'], 'Asha'));
        $bala = $students->first(fn ($r) => str_starts_with($r['student'], 'Bala'));
        $this->assertSame(2, $asha['handed_in']);
        $this->assertSame(7.0, $asha['average']);
        $this->assertSame(2, $bala['pending']);
        $this->assertNull($bala['average']);
    }

    public function test_feedback_reports_aggregate_anonymously(): void
    {
        $this->foundation();
        [, $staff] = $this->makeTeacher($this->sectionA);
        $service = app(FeedbackService::class);
        $secret = $this->makeUser('Very Secret Name');
        $a = $service->submit(['subject_type' => 'teacher', 'subject_id' => $staff->id, 'category' => 'academic', 'overall_rating' => 5, 'submitted_by' => $secret->id, 'is_anonymous' => true]);
        $service->submit(['subject_type' => 'teacher', 'subject_id' => $staff->id, 'category' => 'academic', 'overall_rating' => 3]);
        $b = $service->submit(['subject_type' => 'school', 'category' => 'facility', 'overall_rating' => 2]);
        $a->reply($this->makeUser()->id, 'ok', 'admin');
        $b->resolve();
        FeedbackCampaignFactory::open();
        $this->userWith([P::FEEDBACK_REPORTS]);

        $page = Livewire::test(FeedbackReports::class)->assertOk()->assertDontSee('Very Secret Name');
        $stats = $page->instance()->stats();

        $this->assertSame(3, $stats['total']);
        $this->assertSame(1, $stats['resolved']);
        $this->assertSame(1, $stats['in_progress']);
        $this->assertSame(1, $stats['open']);
        $this->assertSame(3.33, $stats['avg_rating']);
        $this->assertSame(33, $stats['response_rate']);
        $this->assertSame(33, $stats['resolution_rate']);
        $this->assertSame(1, $stats['campaigns_open']);
        $this->assertSame([['teacher' => $staff->full_name, 'submissions' => 2, 'avg_rating' => 4.0]], $stats['by_teacher']);
        $this->assertSame(['Academic' => 2, 'Facility' => 1], collect($stats['by_category'])->pluck('submissions', 'category')->all());
    }

    // ---------------------------------------------------------------- timetable

    private function period(ClassSection $section, int $teacherId, int $day = 1, int $no = 1, bool $break = false): void
    {
        $timetable = Timetable::query()->where('class_section_id', $section->id)->first() ?? Timetable::create(['class_section_id' => $section->id, 'name' => 'T']);

        TimetablePeriod::create([
            'timetable_id' => $timetable->id, 'day_of_week' => $day, 'period_no' => $no,
            'start_time' => sprintf('%02d:00:00', 8 + $no), 'end_time' => sprintf('%02d:45:00', 8 + $no),
            'teacher_id' => $teacherId, 'is_break' => $break,
        ]);
    }

    public function test_teachers_with_periods_in_a_section_are_addressed_by_its_notices(): void
    {
        $this->foundation();
        $this->enable('notice', ['in_app']);
        [$classTeacher] = $this->makeTeacher($this->sectionA);
        $visiting = $this->makeUser('Visiting');
        $this->makeStaff($visiting);
        $elsewhere = $this->makeUser('Elsewhere');
        $this->makeStaff($elsewhere);
        $onlyBreak = $this->makeUser('Break duty');
        $this->makeStaff($onlyBreak);
        $this->period($this->sectionA, $visiting->id);
        $this->period($this->sectionB, $elsewhere->id);
        $this->period($this->sectionA, $onlyBreak->id, 2, 2, true);

        $this->assertTrue(TimetableLookup::enabled());

        $notice = Notice::create(['title' => 'Staff', 'is_published' => true, 'audience' => ['roles' => ['Teacher'], 'class_section_ids' => [$this->sectionA->id]]]);
        app(CommunicationService::class)->dispatchNotice($notice);

        $this->assertSame(1, $classTeacher->notifications()->count());
        $this->assertSame(1, $visiting->notifications()->count());
        $this->assertSame(0, $elsewhere->notifications()->count());
        $this->assertSame(0, $onlyBreak->notifications()->count(), 'a break period is not teaching');
    }

    public function test_the_timetable_lookup_can_be_switched_off(): void
    {
        $this->foundation();
        $this->enable('notice', ['in_app']);
        $visiting = $this->makeUser('Visiting');
        $this->makeStaff($visiting);
        $this->period($this->sectionA, $visiting->id);
        config(['classivo-communication.timetable' => false]);

        $this->assertFalse(TimetableLookup::enabled());

        app(CommunicationService::class)->dispatchNotice(Notice::create(['title' => 'Staff', 'is_published' => true, 'audience' => ['roles' => ['Teacher'], 'class_section_ids' => [$this->sectionA->id]]]));

        $this->assertSame(0, $visiting->notifications()->count());
    }

    public function test_a_teachers_sections_include_the_timetable(): void
    {
        $this->foundation();
        [$teacher] = $this->makeTeacher($this->sectionA);
        $this->period($this->sectionB, $teacher->id);
        $this->actingAs($teacher);

        $this->assertEqualsCanonicalizing([$this->sectionA->id, $this->sectionB->id], Actor::teacherSectionIds());

        config(['classivo-communication.timetable' => false]);
        $this->assertSame([$this->sectionA->id], Actor::teacherSectionIds());
    }

    public function test_without_the_timetable_tables_the_lookup_is_disabled_quietly(): void
    {
        $this->foundation();
        Schema::drop('timetable_substitutions');
        Schema::drop('timetable_periods');

        $this->assertFalse(TimetableLookup::enabled());
        $this->assertCount(0, TimetableLookup::teacherUserIdsForSections([$this->sectionA->id]));
        $this->assertSame([], TimetableLookup::sectionIdsForTeacher(1));
    }
}

/** Tiny helper kept next to the test that uses it. */
class FeedbackCampaignFactory
{
    public static function open(): void
    {
        FeedbackCampaign::create(['title' => 'Open one', 'status' => 'open']);
    }
}
