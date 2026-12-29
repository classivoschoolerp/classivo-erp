<?php

namespace Classivo\OnlineExams\Tests\Feature;

use Classivo\Core\Models\SchoolClass;
use Classivo\OnlineExams\Filament\Student\Pages\MyOnlineExams;
use Classivo\OnlineExams\Filament\Student\Pages\TakeOnlineExam;
use Classivo\OnlineExams\Models\OnlineExamAttempt;
use Classivo\OnlineExams\Services\OnlineExamService;
use Classivo\OnlineExams\Tests\Support\User;
use Classivo\OnlineExams\Tests\TestCase;
use Filament\Facades\Filament;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

class StudentPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSchool();
        Filament::setCurrentPanel('student');
    }

    private function take(int $examId)
    {
        return Livewire::withQueryParams(['exam' => $examId])->test(TakeOnlineExam::class);
    }

    public function test_list_shows_only_open_exams_for_the_students_class(): void
    {
        [$user] = $this->studentLogin('Asha', 1);
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $mine = $this->makeExam([$q], ['title' => 'My Unit Test']);
        $this->makeExam([$q], ['title' => 'Closed Test', 'status' => false]);
        $class2 = SchoolClass::create(['name' => 'Grade 2', 'numeric_order' => 2]);
        $this->makeExam([$q], ['title' => 'Other Class Test', 'class_id' => $class2->id]);

        $this->actingAs($user);

        Livewire::test(MyOnlineExams::class)
            ->assertSee('My Unit Test')
            ->assertDontSee('Closed Test')
            ->assertDontSee('Other Class Test');

        $this->assertNotNull($mine);
    }

    public function test_pages_are_denied_without_the_take_permission(): void
    {
        [$user] = $this->studentLogin('Asha', 1, canTake: false);
        $exam = $this->makeExam([$this->question('mcq_single', [['A', true], ['B', false]])]);
        $this->actingAs($user);

        $this->assertFalse(MyOnlineExams::canAccess());
        $this->assertFalse(TakeOnlineExam::canAccess());
        $this->get('/student/online-exams')->assertForbidden();
        $this->get('/student/online-exams/take?exam='.$exam->id)->assertForbidden();
    }

    public function test_a_user_without_a_student_record_is_refused(): void
    {
        $this->withoutExceptionHandling();
        $user = $this->grant(User::create(['name' => 'Teacher']), 'online_exam.take');
        $exam = $this->makeExam([$this->question('mcq_single', [['A', true], ['B', false]])]);
        $this->actingAs($user);

        try {
            $this->take($exam->id);
            $this->fail('expected 403');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_full_attempt_save_next_submit_and_auto_grade(): void
    {
        [$user, $student] = $this->studentLogin('Asha', 1);
        $single = $this->question('mcq_single', [['A', true], ['B', false]]);
        $multi = $this->question('mcq_multiple', [['A', true], ['B', true], ['C', false]]);
        $fill = $this->question('fill_blank', [], ['correct_answer' => 'Paris']);
        $exam = $this->makeExam([$single, $multi, $fill], ['pass_marks' => 4]);
        $this->actingAs($user);

        $page = $this->take($exam->id)
            ->assertSee('Start exam')
            ->call('startAttempt')
            ->assertSee('Question 1 of 3')
            ->set('responses.'.$single->id.'.options', [$this->rightOption($single)])
            ->call('saveAndNext')
            ->assertSet('current', 1)
            ->set('responses.'.$multi->id.'.options', [$multi->options[0]->id, $multi->options[1]->id])
            ->call('markForReviewAndNext')
            ->assertSet('current', 2)
            ->set('responses.'.$fill->id.'.text', 'paris')
            ->call('submit')
            ->assertSee('PASS');

        $attempt = OnlineExamAttempt::where('student_id', $student->id)->first();
        $this->assertSame('submitted', $attempt->status);
        $this->assertEquals(6.0, (float) $attempt->score);
        $this->assertSame(3, $attempt->correct_count);
        $this->assertTrue($attempt->answers()->where('question_bank_id', $multi->id)->first()->is_marked_for_review);
        $page->assertSee('Answer review');
    }

    public function test_timer_expiry_auto_submits_and_grades_from_the_screen(): void
    {
        [$user, $student] = $this->studentLogin('Asha', 1);
        $q1 = $this->question('mcq_single', [['A', true], ['B', false]]);
        $q2 = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q1, $q2], ['duration_minutes' => 20, 'pass_marks' => 2]);
        $this->actingAs($user);

        $page = $this->take($exam->id)
            ->call('startAttempt')
            ->set('responses.'.$q1->id.'.options', [$this->rightOption($q1)])
            ->call('saveAndNext')
            // typed on the last question but never saved when time runs out:
            ->set('responses.'.$q2->id.'.options', [$this->rightOption($q2)]);

        $this->assertGreaterThan(1100, $page->instance()->remainingSeconds());

        $this->travel(21)->minutes();
        $page->call('checkTimeout')->assertSet('expired', true)->assertSee('Time is up');

        $attempt = OnlineExamAttempt::where('student_id', $student->id)->first();
        $this->assertSame('auto_submitted', $attempt->status);
        $this->assertEquals(2.0, (float) $attempt->score, 'only the answer saved before the deadline counts');
        $this->assertSame(1, $attempt->correct_count);
        $this->assertSame(1, $attempt->unanswered_count);
        $this->assertTrue($attempt->is_passed);
        $this->assertSame(1, $attempt->rank);
        $this->assertSame(0, $page->instance()->remainingSeconds());
    }

    public function test_navigating_after_the_deadline_closes_the_attempt(): void
    {
        [$user, $student] = $this->studentLogin('Asha', 1);
        $qs = [$this->question('mcq_single', [['A', true], ['B', false]]), $this->question('mcq_single', [['A', true], ['B', false]])];
        $exam = $this->makeExam($qs, ['duration_minutes' => 5]);
        $this->actingAs($user);

        $page = $this->take($exam->id)->call('startAttempt');
        $this->travel(6)->minutes();
        $page->call('saveAndNext');

        $this->assertSame('auto_submitted', OnlineExamAttempt::where('student_id', $student->id)->value('status'));
    }

    public function test_reopening_an_expired_attempt_auto_submits_it_on_mount(): void
    {
        [$user, $student] = $this->studentLogin('Asha', 1);
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q], ['duration_minutes' => 5]);
        $attempt = app(OnlineExamService::class)->startAttempt($exam, $student);
        app(OnlineExamService::class)->saveAnswer($attempt, $q, [$this->rightOption($q)]);
        $this->actingAs($user);

        $this->travel(10)->minutes();
        $this->take($exam->id)->assertSet('expired', true);

        $this->assertSame('auto_submitted', $attempt->refresh()->status);
        $this->assertEquals(2.0, (float) $attempt->score);
    }

    public function test_resume_restores_saved_responses(): void
    {
        [$user, $student] = $this->studentLogin('Asha', 1);
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q]);
        $attempt = app(OnlineExamService::class)->startAttempt($exam, $student);
        app(OnlineExamService::class)->saveAnswer($attempt, $q, [$this->rightOption($q)], null, true);
        $this->actingAs($user);

        $this->take($exam->id)
            ->assertSet('attemptId', $attempt->id)
            ->assertSet('responses.'.$q->id.'.options', [$this->rightOption($q)])
            ->assertSet('responses.'.$q->id.'.review', true);
    }

    public function test_result_stays_hidden_until_published_when_the_exam_holds_results_back(): void
    {
        [$user, $student] = $this->studentLogin('Asha', 1);
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q], ['show_result_immediately' => false]);
        $this->actingAs($user);

        $this->take($exam->id)->call('startAttempt')
            ->set('responses.'.$q->id.'.options', [$this->rightOption($q)])
            ->call('submit')
            ->assertSee('Results will be shown once they are published')
            ->assertDontSee('PASS')
            ->assertDontSee('Answer review');

        app(OnlineExamService::class)->setPublished($exam, true);

        $this->take($exam->id)->assertSee('Your last attempt: 2 / 2');
    }

    public function test_correct_answers_are_hidden_when_the_exam_says_so(): void
    {
        [$user] = $this->studentLogin('Asha', 1);
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q], ['show_correct_answers' => false]);
        $this->actingAs($user);

        $this->take($exam->id)->call('startAttempt')->call('submit')->assertSee('FAIL')->assertDontSee('Answer review');
    }

    public function test_answer_key_stays_hidden_while_a_retake_is_still_possible(): void
    {
        [$user] = $this->studentLogin('Asha', 1);
        $q = $this->question('mcq_single', [['Right Answer', true], ['Wrong Answer', false]]);
        $exam = $this->makeExam([$q], ['attempts_allowed' => 2, 'show_result_immediately' => true, 'show_correct_answers' => true]);
        $this->actingAs($user);

        // Blank first attempt: score shown, but no answer key while attempt 2 remains.
        $this->take($exam->id)->call('startAttempt')->call('submit')
            ->assertSee('FAIL')->assertDontSee('Answer review');

        // Final attempt used up: the answer key is shown.
        $this->take($exam->id)->call('startAttempt')->call('submit')
            ->assertSee('Answer review');
    }

    public function test_ids_are_locked_and_other_students_attempts_are_unreachable(): void
    {
        [$user, $student] = $this->studentLogin('Asha', 1);
        [, $other] = $this->studentLogin('Bela', 2);
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q]);
        $theirs = app(OnlineExamService::class)->startAttempt($exam, $other);
        $this->actingAs($user);

        $page = $this->take($exam->id);

        try {
            $page->set('attemptId', $theirs->id);
            $this->fail('attemptId must be locked');
        } catch (CannotUpdateLockedPropertyException) {
            $this->assertTrue(true);
        }

        $this->assertNull($page->instance()->attempt);
        $page->call('submit');
        $this->assertSame('in_progress', $theirs->refresh()->status, "another student's attempt is untouched");
        $this->assertSame(0, OnlineExamAttempt::where('student_id', $student->id)->count());
    }

    public function test_an_exam_for_another_class_or_a_closed_exam_is_a_404(): void
    {
        $this->withoutExceptionHandling();
        [$user] = $this->studentLogin('Asha', 1);
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $class2 = SchoolClass::create(['name' => 'Grade 2', 'numeric_order' => 2]);
        $foreign = $this->makeExam([$q], ['class_id' => $class2->id]);
        $closed = $this->makeExam([$q], ['status' => false]);
        $this->actingAs($user);

        foreach ([$foreign, $closed] as $exam) {
            try {
                $this->take($exam->id);
                $this->fail('expected 404');
            } catch (HttpException $e) {
                $this->assertSame(404, $e->getStatusCode());
            }
        }
    }

    public function test_cannot_start_an_exam_outside_its_window(): void
    {
        [$user, $student] = $this->studentLogin('Asha', 1);
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q], ['start_at' => now()->addHour()]);
        $this->actingAs($user);

        $this->take($exam->id)->call('startAttempt')->assertSet('attemptId', null);

        $this->assertSame(0, OnlineExamAttempt::where('student_id', $student->id)->count());
    }

    public function test_question_html_is_sanitised_and_correct_answers_are_not_in_the_in_progress_html(): void
    {
        [$user] = $this->studentLogin('Asha', 1);
        $q = $this->question('mcq_single', [['Right One', true], ['Wrong One', false]], ['question_text' => '<p>Hi</p><script>alert(1)</script>']);
        $exam = $this->makeExam([$q]);
        $this->actingAs($user);

        $html = $this->take($exam->id)->call('startAttempt')->html();

        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringContainsString('Right One', $html);
        $this->assertStringNotContainsString('is_correct', $html);
    }
}
