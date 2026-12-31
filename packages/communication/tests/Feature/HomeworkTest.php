<?php

namespace Classivo\Communication\Tests\Feature;

use Classivo\Communication\Events\HomeworkAssigned;
use Classivo\Communication\Models\Homework;
use Classivo\Communication\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;

class HomeworkTest extends TestCase
{
    private function homework(array $attrs = []): Homework
    {
        return Homework::create(array_merge([
            'class_section_id' => $this->sectionA->id,
            'subject_id' => $this->makeSubject()->id,
            'title' => 'Chapter 1 exercises',
            'homework_date' => '2026-12-01',
            'submission_date' => '2026-12-05',
            'max_marks' => 10,
        ], $attrs));
    }

    public function test_creating_homework_fans_out_one_pending_submission_per_active_student(): void
    {
        $this->foundation();
        Event::fake([HomeworkAssigned::class]);
        $this->makeStudent($this->sectionA);
        $this->makeStudent($this->sectionA);
        $this->makeStudent($this->sectionA, ['status' => 'inactive']);
        $this->makeStudent($this->sectionB);

        $homework = $this->homework();

        $this->assertSame(2, $homework->submissions()->count());
        $this->assertSame(['pending'], $homework->submissions()->pluck('status')->unique()->all());
        $this->assertSame($this->sectionA->class_id, $homework->class_id, 'the class is derived from the section');
        Event::assertDispatched(HomeworkAssigned::class);
    }

    public function test_sync_only_adds_the_missing_students(): void
    {
        $this->foundation();
        $this->makeStudent($this->sectionA);
        $homework = $this->homework();

        $this->makeStudent($this->sectionA);

        $this->assertSame(1, $homework->syncSubmissions());
        $this->assertSame(0, $homework->syncSubmissions());
        $this->assertSame(2, $homework->submissions()->count());
    }

    public function test_submitting_on_time_and_late(): void
    {
        $this->foundation();
        $this->makeStudent($this->sectionA);
        $homework = $this->homework();
        $submission = $homework->submissions()->first();

        $this->assertFalse($submission->isSubmitted());
        $this->assertNull($submission->wasLate());

        $submission->submit('Done', '2026-12-05 23:00:00');
        $this->assertSame('submitted', $submission->fresh()->status);
        $this->assertTrue($submission->fresh()->isLockedForResubmission());
        $this->assertFalse($submission->fresh()->wasLate());

        $late = $this->homework(['title' => 'Late one'])->submissions()->first();
        $late->submit('Sorry', '2026-12-06 08:00:00');
        $this->assertSame('late', $late->fresh()->status);
        $this->assertTrue($late->fresh()->wasLate());
    }

    public function test_evaluating_records_marks_remarks_and_the_evaluator(): void
    {
        $this->foundation();
        $user = $this->userWith([]);
        $this->makeStudent($this->sectionA);
        $submission = $this->homework()->submissions()->first();
        $submission->submit('Done', '2026-12-02');

        $submission->evaluate(8.5, 'Neat work');

        $fresh = $submission->fresh();
        $this->assertSame('evaluated', $fresh->status);
        $this->assertSame('8.50', $fresh->marks_obtained);
        $this->assertSame('Neat work', $fresh->remarks);
        $this->assertSame($user->id, $fresh->evaluated_by);
        $this->assertNotNull($fresh->evaluated_at);

        $submission->evaluate('', null);
        $this->assertNull($submission->fresh()->marks_obtained, 'an empty mark clears the marks');
    }

    public function test_marks_rules_follow_the_ceiling(): void
    {
        $this->foundation();
        $capped = $this->homework(['max_marks' => 10]);
        $open = $this->homework(['max_marks' => null, 'title' => 'Ungraded ceiling']);

        $passes = fn (Homework $h, $marks) => Validator::make(['marks' => $marks], ['marks' => $h->marksRules()])->passes();

        $this->assertTrue($passes($capped, 10));
        $this->assertFalse($passes($capped, 11));
        $this->assertFalse($passes($capped, -1));
        $this->assertTrue($passes($open, 500));
        $this->assertNull($open->maxMarksValue());
    }

    public function test_the_author_is_stamped(): void
    {
        $this->foundation();
        $user = $this->userWith([]);

        $this->assertSame($user->id, $this->homework()->created_by);
    }
}
