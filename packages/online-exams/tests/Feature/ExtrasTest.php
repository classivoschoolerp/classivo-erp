<?php

namespace Classivo\OnlineExams\Tests\Feature;

use Classivo\Core\Models\School;
use Classivo\OnlineExams\Filament\Guardian\Pages\ChildOnlineExamResults;
use Classivo\OnlineExams\Filament\Imports\QuestionBankImporter;
use Classivo\OnlineExams\Filament\Resources\QuestionBanks\Pages\ListQuestionBanks;
use Classivo\OnlineExams\Models\QuestionBank;
use Classivo\OnlineExams\Models\QuestionGroup;
use Classivo\OnlineExams\Services\OnlineExamService;
use Classivo\OnlineExams\Tests\Support\User;
use Classivo\OnlineExams\Tests\TestCase;
use Classivo\Students\Models\Guardian;
use Filament\Actions\Imports\Models\Import;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

class ExtrasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSchool();
    }

    private function examWithAttempt(array $examAttrs = []): array
    {
        $q = $this->question('mcq_single', [['Right Answer', true], ['Wrong Answer', false]]);
        $exam = $this->makeExam([$q], $examAttrs + ['title' => 'Paper Exam']);
        $student = $this->makeStudent('Asha', 1);
        $svc = app(OnlineExamService::class);
        $attempt = $svc->startAttempt($exam, $student);
        $svc->saveAnswer($attempt, $q, [$this->rightOption($q)]);
        $svc->submitAttempt($attempt);

        return [$exam, $student, $attempt->refresh(), $q];
    }

    public function test_pdfs_are_permission_gated_and_render(): void
    {
        [$exam] = $this->examWithAttempt();

        $this->actingAs(User::create(['name' => 'Plain']));
        $this->get(route('classivo-online-exams.question-paper', $exam))->assertForbidden();
        $this->get(route('classivo-online-exams.answer-key', $exam))->assertForbidden();

        $this->actingAs($this->grant(User::create(['name' => 'Teacher']), 'online_exam.manage_exams'));
        $paper = $this->get(route('classivo-online-exams.question-paper', $exam));
        $paper->assertOk();
        $this->assertStringStartsWith('%PDF', $paper->getContent());
        $this->get(route('classivo-online-exams.answer-key', ['onlineExam' => $exam->id, 'download' => 1]))
            ->assertOk()->assertHeader('content-disposition');
    }

    public function test_pdfs_refuse_another_schools_exam(): void
    {
        [$exam] = $this->examWithAttempt();
        $other = School::create(['name' => 'Second School', 'code' => 'SEC']);
        $exam->newQueryWithoutScopes()->whereKey($exam->id)->update(['school_id' => $other->id]);

        $this->actingAs($this->grant(User::create(['name' => 'Teacher']), 'online_exam.manage_exams'));
        // A real request starts with the scopes off until ResolveTenantContext runs.
        current_context()->markResolved(false);

        $this->get(route('classivo-online-exams.answer-key', $exam->id))->assertNotFound();
        $this->get(route('classivo-online-exams.question-paper', $exam->id))->assertNotFound();
    }

    public function test_pdf_requires_login(): void
    {
        [$exam] = $this->examWithAttempt();

        $this->getJson(route('classivo-online-exams.answer-key', $exam))->assertUnauthorized();
    }

    public function test_pdf_view_marks_answers_only_in_the_key(): void
    {
        [$exam] = $this->examWithAttempt();
        $data = fn (bool $w) => view('classivo-online-exams::pdf.question-paper', [
            'exam' => $exam, 'questions' => $exam->questions()->with('options')->get(), 'withAnswers' => $w,
            'school' => null, 'branch' => null,
        ])->render();

        $this->assertStringNotContainsString('class="correct"', $data(false));
        $this->assertStringContainsString('class="correct"', $data(true));
        $this->assertStringContainsString('Question Paper', $data(false));
    }

    public function test_csv_importer_builds_questions_with_options_and_lookups(): void
    {
        $map = array_combine(
            ['question_text', 'type', 'subject', 'group', 'level', 'marks', 'negative_marks', 'correct_answer', 'options', 'correct_options'],
            ['question_text', 'type', 'subject', 'group', 'level', 'marks', 'negative_marks', 'correct_answer', 'options', 'correct_options'],
        );
        $this->makeSubject('Maths');

        $importer = new QuestionBankImporter(new Import, $map, []);
        $importer([
            'question_text' => '2 + 2?', 'type' => 'mcq_single', 'subject' => 'Maths', 'group' => 'Arithmetic', 'level' => 'Easy',
            'marks' => '2', 'negative_marks' => '0.5', 'correct_answer' => '', 'options' => '3|4|5', 'correct_options' => '2',
        ]);
        (new QuestionBankImporter(new Import, $map, []))([
            'question_text' => 'Capital of France?', 'type' => 'fill_blank', 'subject' => '', 'group' => 'Arithmetic', 'level' => '',
            'marks' => '', 'negative_marks' => '', 'correct_answer' => 'Paris', 'options' => '', 'correct_options' => '',
        ]);
        (new QuestionBankImporter(new Import, $map, []))([
            'question_text' => 'Unknown type?', 'type' => 'nonsense', 'subject' => '', 'group' => '', 'level' => '',
            'marks' => '', 'negative_marks' => '', 'correct_answer' => '', 'options' => '', 'correct_options' => '',
        ]);

        $this->assertSame(3, QuestionBank::count());
        $mcq = QuestionBank::firstWhere('question_text', '2 + 2?');
        $this->assertSame(['3', '4', '5'], $mcq->options->pluck('option_text')->all());
        $this->assertSame(['4'], $mcq->options->where('is_correct', true)->pluck('option_text')->values()->all());
        $this->assertNotNull($mcq->subject_id);
        $this->assertSame(1, QuestionGroup::count(), 'group reused, not duplicated');
        $this->assertSame('Paris', QuestionBank::firstWhere('type', 'fill_blank')->correct_answer);
        $this->assertEquals(1.0, (float) QuestionBank::firstWhere('question_text', 'Capital of France?')->marks);
        $this->assertSame('mcq_single', QuestionBank::firstWhere('question_text', 'Unknown type?')->type);
    }

    public function test_import_action_is_shown_only_with_manage_questions(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs($this->grant(User::create(['name' => 'T']), 'online_exam.manage_questions'));

        Livewire::test(ListQuestionBanks::class)
            ->assertActionVisible(TestAction::make('import')->table());

        $this->actingAs($this->grant(User::create(['name' => 'Only exams']), 'online_exam.manage_exams'));
        $this->get('/admin/question-banks')->assertForbidden();
    }

    public function test_guardian_sees_only_published_results_of_own_children(): void
    {
        Filament::setCurrentPanel('guardian');
        [, $student, $attempt] = $this->examWithAttempt(['show_result_immediately' => false]);
        $sibling = $this->makeStudent('Bela', 2);
        $svc = app(OnlineExamService::class);
        $stranger = $this->makeStudent('Chitra', 3);

        $q = QuestionBank::first();
        foreach ([$sibling, $stranger] as $s) {
            $a = $svc->startAttempt($attempt->onlineExam, $s);
            $svc->saveAnswer($a, $q, [$this->rightOption($q)]);
            $svc->submitAttempt($a);
        }

        $user = $this->grant(User::create(['name' => 'Parent']), 'online_exam.view_child_results');
        $guardian = Guardian::create(['name' => 'Parent', 'relation' => 'father', 'user_id' => $user->id]);
        $guardian->students()->attach([$student->id, $sibling->id]);
        $this->actingAs($user);

        // nothing published yet
        Livewire::test(ChildOnlineExamResults::class)->assertSee('No published online exam results yet.');

        $svc->setPublished($attempt->onlineExam, true);

        Livewire::test(ChildOnlineExamResults::class)
            ->assertSee('Asha Test')->assertSee('Bela Test')
            ->assertDontSee('Chitra Test');
    }

    public function test_guardian_page_is_denied_without_permission_and_for_non_guardians(): void
    {
        Filament::setCurrentPanel('guardian');
        $this->actingAs(User::create(['name' => 'Plain']));
        $this->assertFalse(ChildOnlineExamResults::canAccess());

        $this->actingAs($this->grant(User::create(['name' => 'NoKids']), 'online_exam.view_child_results'));
        Livewire::test(ChildOnlineExamResults::class)->assertSee('No published online exam results yet.');
    }
}
