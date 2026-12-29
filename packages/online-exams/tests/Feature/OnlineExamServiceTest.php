<?php

namespace Classivo\OnlineExams\Tests\Feature;

use Classivo\Core\Models\ClassSection;
use Classivo\Core\Models\SchoolClass;
use Classivo\Core\Models\Section;
use Classivo\OnlineExams\Contracts\AttemptGate;
use Classivo\OnlineExams\Events\OnlineExamAttemptGraded;
use Classivo\OnlineExams\Events\OnlineExamAttemptSubmitted;
use Classivo\OnlineExams\Events\OnlineExamResultsPublished;
use Classivo\OnlineExams\Events\OnlineExamResultsUnpublished;
use Classivo\OnlineExams\Models\OnlineExamAttempt;
use Classivo\OnlineExams\Services\OnlineExamService;
use Classivo\OnlineExams\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use RuntimeException;

class OnlineExamServiceTest extends TestCase
{
    private OnlineExamService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSchool();
        $this->svc = app(OnlineExamService::class);
    }

    public function test_attach_manual_and_random_keep_total_marks_in_sync(): void
    {
        $a = $this->question('mcq_single', [['x', true], ['y', false]]);
        $b = $this->question('mcq_single', [['x', true], ['y', false]], ['marks' => 3]);
        $c = $this->question('numeric', [], ['correct_answer' => '4', 'marks' => 5]);

        $exam = $this->makeExam([$a, $b]);
        $this->assertEquals(5.0, (float) $exam->total_marks);

        $this->assertSame(1, $this->svc->attachRandomFromBank($exam, [['count' => 1, 'marks' => 5]]));
        $this->assertSame(3, $exam->examQuestions()->count());
        $this->assertEquals(10.0, (float) $exam->refresh()->total_marks);
        $this->assertNotNull($c->id);
    }

    public function test_auto_grading_every_objective_type_with_negative_marking(): void
    {
        $single = $this->question('mcq_single', [['A', true], ['B', false]]);
        $multi = $this->question('mcq_multiple', [['A', true], ['B', true], ['C', false]]);
        $tf = $this->question('true_false', [['True', true], ['False', false]]);
        $fill = $this->question('fill_blank', [], ['correct_answer' => 'Delhi']);
        $num = $this->question('numeric', [], ['correct_answer' => '3.50']);
        $skip = $this->question('mcq_single', [['A', true], ['B', false]]);

        $exam = $this->makeExam([$single, $multi, $tf, $fill, $num, $skip], ['negative_marking' => true, 'pass_marks' => 6]);
        $student = $this->makeStudent('Asha', 1);
        $attempt = $this->svc->startAttempt($exam, $student);

        // single right (+2), multi partially right (wrong, -1), tf wrong (-1), fill right (+2), num right (+2)
        $this->svc->saveAnswer($attempt, $single, [$this->rightOption($single)]);
        $this->svc->saveAnswer($attempt, $multi, [$multi->options[0]->id]);
        $this->svc->saveAnswer($attempt, $tf, [$this->wrongOption($tf)]);
        $this->svc->saveAnswer($attempt, $fill, [], '  delhi ');
        $this->svc->saveAnswer($attempt, $num, [], '3.5');

        $done = $this->svc->submitAttempt($attempt);

        $this->assertSame(OnlineExamAttempt::STATUS_SUBMITTED, $done->status);
        $this->assertEquals(4.0, (float) $done->score);
        $this->assertEquals(12.0, (float) $done->total_marks);
        $this->assertSame(3, $done->correct_count);
        $this->assertSame(2, $done->wrong_count);
        $this->assertSame(1, $done->unanswered_count);
        $this->assertFalse($done->is_passed, 'pass marks 6 not reached');
        $this->assertSame(1, $done->rank);
    }

    public function test_no_negative_marking_unless_the_exam_enables_it(): void
    {
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q]);
        $attempt = $this->svc->startAttempt($exam, $this->makeStudent('Asha', 1));
        $this->svc->saveAnswer($attempt, $q, [$this->wrongOption($q)]);

        $this->assertEquals(0.0, (float) $this->svc->submitAttempt($attempt)->score);
    }

    public function test_descriptive_answers_wait_for_manual_grading_then_retally_and_rerank(): void
    {
        Event::fake([OnlineExamAttemptGraded::class]);

        $mcq = $this->question('mcq_single', [['A', true], ['B', false]]);
        $essay = $this->question('long_answer', [], ['marks' => 5]);
        $exam = $this->makeExam([$mcq, $essay], ['pass_marks' => 4]);

        $ravi = $this->makeStudent('Ravi', 1);
        $meera = $this->makeStudent('Meera', 2);

        $a = $this->svc->startAttempt($exam, $ravi);
        $this->svc->saveAnswer($a, $mcq, [$this->rightOption($mcq)]);
        $this->svc->saveAnswer($a, $essay, [], 'long text');
        $a = $this->svc->submitAttempt($a);

        $b = $this->svc->startAttempt($exam, $meera);
        $this->svc->saveAnswer($b, $mcq, [$this->rightOption($mcq)]);
        $b = $this->svc->submitAttempt($b);

        $this->assertTrue($a->needs_review);
        $this->assertEquals(2.0, (float) $a->score);
        $this->assertSame(1, $a->refresh()->rank);
        $this->assertSame(1, $b->refresh()->rank, 'tie on 2 marks shares rank 1');

        $answer = $a->answers()->where('question_bank_id', $essay->id)->first();
        $this->assertTrue($answer->needs_review);

        $this->svc->gradeSubjectiveAnswer($answer, 99); // clamped to the 5 marks of the question

        $a->refresh();
        $this->assertEquals(7.0, (float) $a->score);
        $this->assertFalse($a->needs_review);
        $this->assertTrue($a->is_passed);
        $this->assertSame(1, $a->rank);
        $this->assertSame(2, $b->refresh()->rank);
        Event::assertDispatched(OnlineExamAttemptGraded::class);
    }

    public function test_timer_expiry_auto_submits_and_grades(): void
    {
        Event::fake([OnlineExamAttemptSubmitted::class]);

        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q], ['duration_minutes' => 10]);
        $attempt = $this->svc->startAttempt($exam, $this->makeStudent('Asha', 1));
        $this->svc->saveAnswer($attempt, $q, [$this->rightOption($q)]);

        $this->assertSame(0, $this->svc->autoSubmitExpired(), 'not expired yet');

        $this->travel(11)->minutes();

        $this->assertTrue($this->svc->hasExpired($attempt));
        $this->assertSame(1, $this->svc->autoSubmitExpired());

        $attempt->refresh();
        $this->assertSame(OnlineExamAttempt::STATUS_AUTO_SUBMITTED, $attempt->status);
        $this->assertEquals(2.0, (float) $attempt->score);
        $this->assertTrue($attempt->is_passed);
        Event::assertDispatched(OnlineExamAttemptSubmitted::class, fn ($e) => $e->autoSubmitted === true);
    }

    public function test_deadline_is_capped_by_exam_end_and_late_saves_are_refused(): void
    {
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q], ['duration_minutes' => 60, 'end_at' => now()->addMinutes(5)]);
        $attempt = $this->svc->startAttempt($exam, $this->makeStudent('Asha', 1));

        $this->assertTrue($this->svc->expiresAt($attempt)->equalTo($exam->end_at));

        $this->svc->saveAnswer($attempt, $q, [$this->wrongOption($q)]);
        $this->travel(5)->minutes();
        $this->travel(30)->seconds(); // past end_at + grace

        $this->assertNull($this->svc->saveAnswer($attempt, $q, [$this->rightOption($q)]), 'late save is refused');
        $this->assertSame(OnlineExamAttempt::STATUS_AUTO_SUBMITTED, $attempt->refresh()->status);
        $this->assertEquals(0.0, (float) $attempt->score, 'the pre-deadline wrong answer stands');
    }

    public function test_a_manual_submit_after_the_deadline_is_recorded_as_auto_submitted(): void
    {
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q], ['duration_minutes' => 5]);
        $attempt = $this->svc->startAttempt($exam, $this->makeStudent('Asha', 1));
        $this->travel(6)->minutes();

        $this->assertSame(OnlineExamAttempt::STATUS_AUTO_SUBMITTED, $this->svc->submitAttempt($attempt)->status);
    }

    public function test_submit_is_idempotent(): void
    {
        Event::fake([OnlineExamAttemptSubmitted::class]);

        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q]);
        $attempt = $this->svc->startAttempt($exam, $this->makeStudent('Asha', 1));
        $this->svc->saveAnswer($attempt, $q, [$this->rightOption($q)]);

        $this->svc->submitAttempt($attempt);
        $again = $this->svc->submitAttempt($attempt);

        $this->assertEquals(2.0, (float) $again->score);
        Event::assertDispatchedTimes(OnlineExamAttemptSubmitted::class, 1);
        $this->assertNull($this->svc->saveAnswer($again, $q, [$this->wrongOption($q)]), 'closed attempts take no more answers');
    }

    public function test_save_answer_ignores_foreign_options_questions_outside_the_exam_and_extra_choices(): void
    {
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $other = $this->question('mcq_single', [['A', true], ['B', false]]);
        $notInExam = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q, $other]);
        $attempt = $this->svc->startAttempt($exam, $this->makeStudent('Asha', 1));

        $this->svc->saveAnswer($attempt, $q, [$this->rightOption($other), $this->wrongOption($q), $this->rightOption($q)]);
        $this->assertSame([$this->wrongOption($q)], $attempt->answers()->first()->selected_options, 'foreign ids dropped, single choice keeps one');

        $this->assertNull($this->svc->saveAnswer($attempt, $notInExam, [$this->rightOption($notInExam)]));
        $this->assertSame(1, $attempt->answers()->count());
    }

    public function test_start_attempt_rules(): void
    {
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $student = $this->makeStudent('Asha', 1);

        // resume
        $exam = $this->makeExam([$q], ['attempts_allowed' => 2]);
        $first = $this->svc->startAttempt($exam, $student);
        $this->assertSame($first->id, $this->svc->startAttempt($exam, $student)->id);

        // attempts exhausted
        $this->svc->submitAttempt($first);
        $second = $this->svc->startAttempt($exam, $student);
        $this->svc->submitAttempt($second);
        $this->expectExceptionMessage('No attempts remaining');
        $this->svc->startAttempt($exam, $student);
    }

    public function test_cannot_start_outside_window_without_questions_when_closed_or_for_another_class(): void
    {
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $student = $this->makeStudent('Asha', 1);

        $future = $this->makeExam([$q], ['start_at' => now()->addHour()]);
        $past = $this->makeExam([$q], ['start_at' => now()->subDays(2), 'end_at' => now()->subDay()]);
        $closed = $this->makeExam([$q], ['status' => false]);
        $empty = $this->makeExam([]);
        $class2 = SchoolClass::create(['name' => 'Grade 2', 'numeric_order' => 2]);
        $other = $this->makeExam([$q], ['class_id' => $class2->id]);
        $sectionB = ClassSection::create(['class_id' => $this->classSection->class_id, 'section_id' => Section::create(['name' => 'B'])->id]);
        $sectionOnly = $this->makeExam([$q], ['section_id' => $sectionB->section_id]);

        foreach ([$future, $past, $closed, $empty, $other, $sectionOnly] as $exam) {
            try {
                $this->svc->startAttempt($exam, $student);
                $this->fail("exam {$exam->title} #{$exam->id} must not start");
            } catch (RuntimeException) {
                $this->assertSame(0, $exam->attempts()->count());
            }
        }

        $inB = $this->makeStudent('Bela', 2, null, $sectionB);
        $this->assertNotNull($this->svc->startAttempt($sectionOnly, $inB));
    }

    public function test_attempt_gate_can_veto_a_start(): void
    {
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q]);

        $this->app->instance(AttemptGate::class, new class implements AttemptGate
        {
            public function allows($exam, $student): bool
            {
                return false;
            }
        });

        $this->expectExceptionMessage('cannot start');
        $this->svc->startAttempt($exam, $this->makeStudent('Asha', 1));
    }

    public function test_publish_and_unpublish_flip_attempts_and_fire_events(): void
    {
        Event::fake([OnlineExamResultsPublished::class, OnlineExamResultsUnpublished::class]);

        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q], ['show_result_immediately' => false]);
        $attempt = $this->svc->submitAttempt($this->svc->startAttempt($exam, $this->makeStudent('Asha', 1)));
        $this->assertFalse($attempt->published);

        $this->svc->setPublished($exam, true);
        $this->assertTrue($exam->refresh()->is_published);
        $this->assertTrue($attempt->refresh()->published);
        Event::assertDispatched(OnlineExamResultsPublished::class);

        $this->svc->setPublished($exam, false);
        $this->assertFalse($attempt->refresh()->published);
        Event::assertDispatched(OnlineExamResultsUnpublished::class);
    }

    public function test_shuffle_is_stable_for_an_attempt(): void
    {
        $qs = [];
        for ($i = 0; $i < 6; $i++) {
            $qs[] = $this->question('mcq_single', [['A', true], ['B', false], ['C', false]]);
        }
        $exam = $this->makeExam($qs, ['shuffle_questions' => true, 'shuffle_options' => true]);
        $attempt = $this->svc->startAttempt($exam, $this->makeStudent('Asha', 1));

        $one = $this->svc->questionsForAttempt($attempt)->pluck('id')->all();
        $two = $this->svc->questionsForAttempt($attempt)->pluck('id')->all();

        $this->assertSame($one, $two);
        $this->assertCount(6, $one);
    }

    public function test_console_command_submits_expired_attempts(): void
    {
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q], ['duration_minutes' => 5]);
        $attempt = $this->svc->startAttempt($exam, $this->makeStudent('Asha', 1));

        $this->travel(6)->minutes();
        $this->artisan('online-exams:auto-submit')->expectsOutputToContain('Auto-submitted 1')->assertSuccessful();

        $this->assertTrue($attempt->refresh()->isSubmitted());
    }
}
