<?php

namespace Classivo\OnlineExams\Tests\Feature;

use Classivo\OnlineExams\Filament\Pages\OnlineExamResults;
use Classivo\OnlineExams\Filament\Resources\OnlineExams\Pages\CreateOnlineExam;
use Classivo\OnlineExams\Filament\Resources\OnlineExams\Pages\EditOnlineExam;
use Classivo\OnlineExams\Filament\Resources\OnlineExams\Pages\ListOnlineExams;
use Classivo\OnlineExams\Filament\Resources\OnlineExams\RelationManagers\QuestionsRelationManager;
use Classivo\OnlineExams\Filament\Resources\QuestionBanks\Pages\CreateQuestionBank;
use Classivo\OnlineExams\Filament\Resources\QuestionBanks\Pages\ListQuestionBanks;
use Classivo\OnlineExams\Filament\Resources\QuestionGroups\Pages\CreateQuestionGroup;
use Classivo\OnlineExams\Filament\Resources\QuestionLevels\Pages\CreateQuestionLevel;
use Classivo\OnlineExams\Models\OnlineExam;
use Classivo\OnlineExams\Models\QuestionBank;
use Classivo\OnlineExams\Models\QuestionGroup;
use Classivo\OnlineExams\Models\QuestionLevel;
use Classivo\OnlineExams\Services\OnlineExamService;
use Classivo\OnlineExams\Tests\Support\User;
use Classivo\OnlineExams\Tests\TestCase;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AdminPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSchool();
        Filament::setCurrentPanel('admin');
    }

    private function actingWith(string ...$permissions): User
    {
        $user = $this->grant(User::create(['name' => 'Staff']), ...$permissions);
        $this->actingAs($user);

        return $user;
    }

    public function test_resources_are_forbidden_without_permission(): void
    {
        $this->actingWith();

        foreach (['question-banks', 'question-groups', 'question-levels', 'online-exams'] as $slug) {
            $this->get("/admin/{$slug}")->assertForbidden();
        }

        $this->get('/admin/online-exam-results')->assertForbidden();
    }

    public function test_question_permissions_open_only_the_question_resources(): void
    {
        $this->actingWith('online_exam.manage_questions');

        $this->get('/admin/question-banks')->assertSuccessful();
        $this->get('/admin/question-groups')->assertSuccessful();
        $this->get('/admin/question-levels')->assertSuccessful();
        $this->get('/admin/online-exams')->assertForbidden();
    }

    public function test_create_group_level_and_a_single_choice_question(): void
    {
        $this->actingWith('online_exam.manage_questions');

        Livewire::test(CreateQuestionGroup::class)->fillForm(['name' => 'Algebra'])->call('create')->assertHasNoFormErrors();
        Livewire::test(CreateQuestionLevel::class)->fillForm(['name' => 'Easy', 'order' => 1])->call('create')->assertHasNoFormErrors();
        $this->assertSame(1, QuestionGroup::count());
        $this->assertSame(1, QuestionLevel::count());

        Livewire::test(CreateQuestionBank::class)
            ->fillForm([
                'type' => 'mcq_single',
                'question_text' => '<p>2 + 2?</p>',
                'marks' => 2,
                'options' => [
                    ['option_text' => '3', 'is_correct' => false],
                    ['option_text' => '4', 'is_correct' => true],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $q = QuestionBank::first();
        $this->assertSame(2, $q->options()->count());
        $this->assertNotNull($q->created_by);
    }

    public function test_choice_question_needs_exactly_one_correct_option(): void
    {
        $this->actingWith('online_exam.manage_questions');

        Livewire::test(CreateQuestionBank::class)
            ->fillForm([
                'type' => 'mcq_single',
                'question_text' => '<p>Q</p>',
                'marks' => 1,
                'options' => [
                    ['option_text' => 'a', 'is_correct' => true],
                    ['option_text' => 'b', 'is_correct' => true],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors(['options']);

        $this->assertSame(0, QuestionBank::count());
    }

    public function test_fill_blank_requires_a_correct_answer(): void
    {
        $this->actingWith('online_exam.manage_questions');

        Livewire::test(CreateQuestionBank::class)
            ->fillForm(['type' => 'fill_blank', 'question_text' => '<p>Capital?</p>', 'marks' => 1])
            ->call('create')
            ->assertHasFormErrors(['correct_answer' => 'required']);
    }

    public function test_question_bank_list_renders_and_filters(): void
    {
        $this->actingWith('online_exam.manage_questions');
        $mcq = $this->question('mcq_single', [['A', true], ['B', false]]);
        $essay = $this->question('long_answer');

        Livewire::test(ListQuestionBanks::class)
            ->assertCanSeeTableRecords([$mcq, $essay])
            ->filterTable('type', 'long_answer')
            ->assertCanSeeTableRecords([$essay])
            ->assertCanNotSeeTableRecords([$mcq]);
    }

    public function test_create_online_exam_and_manage_its_questions(): void
    {
        $this->actingWith('online_exam.manage_exams');
        $a = $this->question('mcq_single', [['A', true], ['B', false]]);

        Livewire::test(CreateOnlineExam::class)
            ->fillForm([
                'title' => 'Term test',
                'class_id' => $this->classSection->class_id,
                'duration_minutes' => 45,
                'attempts_allowed' => 1,
                'start_at' => now()->addDay()->format('Y-m-d H:i:s'),
                'end_at' => now()->subDay()->format('Y-m-d H:i:s'),
            ])
            ->call('create')
            ->assertHasFormErrors(['end_at']);

        Livewire::test(CreateOnlineExam::class)
            ->fillForm(['title' => 'Term test', 'class_id' => $this->classSection->class_id, 'duration_minutes' => 45, 'attempts_allowed' => 1])
            ->call('create')
            ->assertHasNoFormErrors();

        $exam = OnlineExam::firstWhere('title', 'Term test');
        $this->assertNotNull($exam);

        Livewire::test(QuestionsRelationManager::class, ['ownerRecord' => $exam, 'pageClass' => EditOnlineExam::class])
            ->callTableAction('addRandom', data: ['count' => 1, 'marks' => 4])
            ->assertHasNoTableActionErrors();

        $this->assertSame(1, $exam->examQuestions()->count());
        $this->assertEquals(4.0, (float) $exam->refresh()->total_marks);
        $this->assertNotNull($a->id);
    }

    public function test_exam_list_publish_action_is_permission_gated(): void
    {
        $q = $this->question('mcq_single', [['A', true], ['B', false]]);
        $exam = $this->makeExam([$q]);

        $this->actingWith('online_exam.manage_exams');
        Livewire::test(ListOnlineExams::class)
            ->assertCanSeeTableRecords([$exam])
            ->assertTableActionHidden('publish', $exam);

        $this->actingWith('online_exam.manage_exams', 'online_exam.publish_results');
        Livewire::test(ListOnlineExams::class)
            ->callTableAction('publish', $exam)
            ->assertHasNoTableActionErrors();

        $this->assertTrue($exam->refresh()->is_published);
    }

    public function test_results_page_lists_attempts_publish_and_grading_are_gated(): void
    {
        $this->withoutExceptionHandling();
        $mcq = $this->question('mcq_single', [['A', true], ['B', false]]);
        $essay = $this->question('long_answer', [], ['marks' => 5]);
        $exam = $this->makeExam([$mcq, $essay], ['show_result_immediately' => false, 'pass_marks' => 5]);
        $svc = app(OnlineExamService::class);
        $attempt = $svc->startAttempt($exam, $this->makeStudent('Asha', 1));
        $svc->saveAnswer($attempt, $mcq, [$this->rightOption($mcq)]);
        $svc->saveAnswer($attempt, $essay, [], 'my essay');
        $svc->submitAttempt($attempt);
        $answer = $attempt->answers()->where('question_bank_id', $essay->id)->first();

        // viewer only: can see, cannot publish or grade
        $this->actingWith('online_exam.view_results');
        $page = Livewire::withQueryParams(['exam' => $exam->id])->test(OnlineExamResults::class)->assertSee('Asha Test')->assertDontSee('my essay');

        foreach ([fn () => $page->call('publish', true), fn () => $page->set('grades.'.$answer->id, '4')->call('saveGrade', $answer->id)] as $try) {
            try {
                $try();
                $this->fail('expected 403');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }
        $this->assertFalse($exam->refresh()->is_published);
        $this->assertTrue($answer->refresh()->needs_review);

        // grader + publisher
        $this->actingWith('online_exam.view_results', 'online_exam.grade', 'online_exam.publish_results');
        Livewire::withQueryParams(['exam' => $exam->id])->test(OnlineExamResults::class)
            ->assertSee('my essay')
            ->set('grades.'.$answer->id, '4')
            ->call('saveGrade', $answer->id)
            ->call('publish', true);

        $attempt->refresh();
        $this->assertEquals(6.0, (float) $attempt->score);
        $this->assertTrue($attempt->is_passed);
        $this->assertTrue($attempt->published);
        $this->assertTrue($exam->refresh()->is_published);
    }

    public function test_results_page_rejects_invalid_marks(): void
    {
        $essay = $this->question('long_answer', [], ['marks' => 5]);
        $exam = $this->makeExam([$essay]);
        $svc = app(OnlineExamService::class);
        $attempt = $svc->startAttempt($exam, $this->makeStudent('Asha', 1));
        $svc->saveAnswer($attempt, $essay, [], 'text');
        $svc->submitAttempt($attempt);
        $answer = $attempt->answers()->first();

        $this->actingWith('online_exam.view_results', 'online_exam.grade');
        Livewire::withQueryParams(['exam' => $exam->id])->test(OnlineExamResults::class)
            ->set('grades.'.$answer->id, '-3')
            ->call('saveGrade', $answer->id);

        $this->assertTrue($answer->refresh()->needs_review);
    }
}
