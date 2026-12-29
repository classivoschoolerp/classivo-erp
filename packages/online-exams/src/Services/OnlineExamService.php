<?php

namespace Classivo\OnlineExams\Services;

use Classivo\OnlineExams\Contracts\AttemptGate;
use Classivo\OnlineExams\Events\OnlineExamAttemptGraded;
use Classivo\OnlineExams\Events\OnlineExamAttemptSubmitted;
use Classivo\OnlineExams\Events\OnlineExamResultsPublished;
use Classivo\OnlineExams\Events\OnlineExamResultsUnpublished;
use Classivo\OnlineExams\Models\OnlineExam;
use Classivo\OnlineExams\Models\OnlineExamAnswer;
use Classivo\OnlineExams\Models\OnlineExamAttempt;
use Classivo\OnlineExams\Models\QuestionBank;
use Classivo\Students\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The CBT engine.
 *
 *  - Build the question set: attachManual() and attachRandomFromBank(), keeping the cached
 *    total_marks in sync.
 *  - Run an attempt: startAttempt() (window, eligibility, attempts_allowed, AttemptGate),
 *    saveAnswer(), submitAttempt() which auto-grades, applies negative marking, tallies,
 *    flags descriptive answers for manual review, decides pass/fail and re-ranks.
 *  - Time out: autoSubmitExpired() submits every in-progress attempt past its deadline.
 *
 * Grading follows QuestionBank::TYPES. Integration with other modules is by events only.
 */
class OnlineExamService
{
    /**
     * @param  array<int, array{question_id:int, marks?:float|int|null, order?:int|null}>|array<int,int>  $items
     */
    public function attachManual(OnlineExam $exam, array $items): int
    {
        $order = (int) $exam->examQuestions()->max('order');
        $attached = 0;

        foreach ($items as $item) {
            $questionId = is_array($item) ? (int) ($item['question_id'] ?? 0) : (int) $item;
            $question = $questionId > 0 ? QuestionBank::find($questionId) : null;

            if (! $question) {
                continue;
            }

            $marks = is_array($item) && isset($item['marks']) ? (float) $item['marks'] : (float) $question->marks;
            $rowOrder = is_array($item) && isset($item['order']) ? (int) $item['order'] : ++$order;

            $exam->examQuestions()->updateOrCreate(
                ['question_bank_id' => $questionId],
                ['marks' => $marks, 'order' => $rowOrder],
            );

            $attached++;
        }

        $this->syncTotalMarks($exam);

        return $attached;
    }

    /**
     * @param  array<int, array{subject_id?:int|null, question_group_id?:int|null, question_level_id?:int|null, count:int, marks?:float|int|null}>  $blocks
     */
    public function attachRandomFromBank(OnlineExam $exam, array $blocks): int
    {
        $alreadyAttached = $exam->examQuestions()->pluck('question_bank_id')->all();
        $order = (int) $exam->examQuestions()->max('order');
        $attached = 0;

        foreach ($blocks as $block) {
            $count = (int) ($block['count'] ?? 0);

            if ($count <= 0) {
                continue;
            }

            $questions = QuestionBank::query()
                ->where('status', true)
                ->when($block['subject_id'] ?? null, fn ($q, $v) => $q->where('subject_id', $v))
                ->when($block['question_group_id'] ?? null, fn ($q, $v) => $q->where('question_group_id', $v))
                ->when($block['question_level_id'] ?? null, fn ($q, $v) => $q->where('question_level_id', $v))
                ->whereNotIn('id', $alreadyAttached)
                ->inRandomOrder()
                ->limit($count)
                ->get();

            foreach ($questions as $question) {
                $marks = isset($block['marks']) ? (float) $block['marks'] : (float) $question->marks;

                $exam->examQuestions()->updateOrCreate(
                    ['question_bank_id' => $question->id],
                    ['marks' => $marks, 'order' => ++$order],
                );

                $alreadyAttached[] = $question->id;
                $attached++;
            }
        }

        $this->syncTotalMarks($exam);

        return $attached;
    }

    public function syncTotalMarks(OnlineExam $exam): float
    {
        $total = (float) $exam->examQuestions()->sum('marks');
        $exam->forceFill(['total_marks' => $total])->saveQuietly();

        return $total;
    }

    /** The class (and section, when set) of the exam matches the student's current placement. */
    public function isEligible(OnlineExam $exam, Student $student): bool
    {
        if (! $exam->class_id) {
            return true;
        }

        $placement = $student->current_class_section;

        if (! $placement || (int) $placement->class_id !== (int) $exam->class_id) {
            return false;
        }

        return ! $exam->section_id || (int) $placement->section_id === (int) $exam->section_id;
    }

    /** Whether a student may start (or resume) an attempt now; null = yes, otherwise the reason. */
    public function startBlocker(OnlineExam $exam, Student $student): ?string
    {
        if (! $exam->status) {
            return __('classivo-online-exams::online-exams.error.not_open');
        }

        if (! $this->isEligible($exam, $student)) {
            return __('classivo-online-exams::online-exams.error.not_eligible');
        }

        if (! app(AttemptGate::class)->allows($exam, $student)) {
            return __('classivo-online-exams::online-exams.error.gate_denied');
        }

        return null;
    }

    /**
     * Start (or resume) a student's attempt. An in-progress attempt is resumed; otherwise the
     * window, eligibility and attempts_allowed are enforced.
     */
    public function startAttempt(OnlineExam $exam, Student $student): OnlineExamAttempt
    {
        if ($reason = $this->startBlocker($exam, $student)) {
            throw new RuntimeException($reason);
        }

        return DB::transaction(function () use ($exam, $student): OnlineExamAttempt {
            $existing = $exam->attempts()
                ->where('student_id', $student->id)
                ->where('status', OnlineExamAttempt::STATUS_IN_PROGRESS)
                ->latest('id')
                ->first();

            if ($existing) {
                return $existing;
            }

            if (! $exam->isWithinWindow()) {
                throw new RuntimeException(__('classivo-online-exams::online-exams.error.outside_window'));
            }

            if (! $exam->examQuestions()->exists()) {
                throw new RuntimeException(__('classivo-online-exams::online-exams.error.no_questions'));
            }

            $used = $exam->attempts()->where('student_id', $student->id)->count();

            if ($used >= max(1, (int) $exam->attempts_allowed)) {
                throw new RuntimeException(__('classivo-online-exams::online-exams.error.no_attempts_left'));
            }

            return $exam->attempts()->create([
                'school_id' => $exam->school_id,
                'branch_id' => $exam->branch_id,
                'session_id' => $exam->session_id,
                'student_id' => $student->id,
                'started_at' => now(),
                'status' => OnlineExamAttempt::STATUS_IN_PROGRESS,
                'total_marks' => (float) $exam->examQuestions()->sum('marks'),
            ]);
        });
    }

    /**
     * Upsert one answer (auto-save). Does not grade. Returns null (and auto-submits the
     * attempt) when the deadline plus grace has passed, or when the attempt is already closed.
     *
     * @param  array<int, int>  $selectedOptions  option ids chosen (choice types)
     */
    public function saveAnswer(
        OnlineExamAttempt $attempt,
        QuestionBank $question,
        array $selectedOptions = [],
        ?string $answerText = null,
        bool $markForReview = false,
    ): ?OnlineExamAnswer {
        if ($attempt->isSubmitted()) {
            return null;
        }

        if ($this->hasExpired($attempt, withGrace: true)) {
            $this->submitAttempt($attempt, auto: true);

            return null;
        }

        if (! $attempt->onlineExam->examQuestions()->where('question_bank_id', $question->id)->exists()) {
            return null;
        }

        // Only options that belong to this question can be chosen.
        $valid = $question->options()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $selected = array_values(array_unique(array_filter(
            array_map('intval', $selectedOptions),
            fn (int $id): bool => in_array($id, $valid, true),
        )));

        if ($question->type !== 'mcq_multiple') {
            $selected = array_slice($selected, 0, 1);
        }

        return $attempt->answers()->updateOrCreate(
            ['question_bank_id' => $question->id],
            [
                'selected_options' => $selected ?: null,
                'answer_text' => $question->isOptionType() ? null : $answerText,
                'is_marked_for_review' => $markForReview,
            ],
        );
    }

    /**
     * Submit and auto-grade an attempt (idempotent). Descriptive answers are held for
     * manual review. Fires OnlineExamAttemptSubmitted.
     */
    public function submitAttempt(OnlineExamAttempt $attempt, bool $auto = false): OnlineExamAttempt
    {
        $attempt->refresh();

        if ($attempt->isSubmitted()) {
            return $attempt;
        }

        $exam = $attempt->onlineExam()->first();
        $auto = $auto || $this->hasExpired($attempt);

        $attempt = DB::transaction(function () use ($attempt, $exam, $auto): OnlineExamAttempt {
            $examQuestions = $exam->examQuestions()->with('question.options')->get();
            $answers = $attempt->answers()->get()->keyBy('question_bank_id');

            $score = 0.0;
            $total = 0.0;
            $correct = 0;
            $wrong = 0;
            $unanswered = 0;
            $needsReview = false;

            foreach ($examQuestions as $eq) {
                $question = $eq->question;
                $marks = (float) $eq->marks;
                $total += $marks;

                /** @var OnlineExamAnswer|null $answer */
                $answer = $answers->get($question->id);

                if (! $answer || $this->isBlank($answer)) {
                    $unanswered++;
                    $answer?->forceFill(['is_correct' => null, 'marks_awarded' => 0, 'needs_review' => false])->save();

                    continue;
                }

                if (! $question->isAutoGradable()) {
                    $needsReview = true;
                    $answer->forceFill(['is_correct' => null, 'marks_awarded' => 0, 'needs_review' => true])->save();

                    continue;
                }

                $isCorrect = $this->isAnswerCorrect($question, $answer);

                if ($isCorrect) {
                    $correct++;
                    $awarded = $marks;
                } else {
                    $wrong++;
                    $awarded = $exam->negative_marking ? -1 * (float) $question->negative_marks : 0.0;
                }

                $score += $awarded;
                $answer->forceFill(['is_correct' => $isCorrect, 'marks_awarded' => $awarded, 'needs_review' => false])->save();
            }

            $attempt->forceFill([
                'submitted_at' => now(),
                'score' => round($score, 2),
                'total_marks' => round($total, 2),
                'correct_count' => $correct,
                'wrong_count' => $wrong,
                'unanswered_count' => $unanswered,
                'needs_review' => $needsReview,
                'is_passed' => round($score, 2) >= (float) $exam->pass_marks,
                'status' => $auto ? OnlineExamAttempt::STATUS_AUTO_SUBMITTED : OnlineExamAttempt::STATUS_SUBMITTED,
                // With "show result immediately" the student sees the score at once.
                'published' => $exam->is_published || $exam->show_result_immediately,
            ])->save();

            $this->recomputeRanks($exam);

            return $attempt->refresh();
        });

        OnlineExamAttemptSubmitted::dispatch($exam, $attempt, $auto);

        return $attempt;
    }

    /** Auto-submit every in-progress attempt whose time has run out. Returns how many. */
    public function autoSubmitExpired(?OnlineExam $exam = null): int
    {
        $query = OnlineExamAttempt::query()
            ->where('status', OnlineExamAttempt::STATUS_IN_PROGRESS)
            ->whereNotNull('started_at')
            ->with('onlineExam');

        if ($exam) {
            $query->where('online_exam_id', $exam->id);
        }

        $count = 0;

        foreach ($query->get() as $attempt) {
            if ($this->hasExpired($attempt)) {
                $this->submitAttempt($attempt, auto: true);
                $count++;
            }
        }

        return $count;
    }

    /** start + duration, capped at the exam's end_at. */
    public function expiresAt(OnlineExamAttempt $attempt): ?Carbon
    {
        $exam = $attempt->onlineExam ?? $attempt->onlineExam()->first();

        if (! $attempt->started_at || ! $exam) {
            return null;
        }

        $deadline = $attempt->started_at->copy()->addMinutes((int) $exam->duration_minutes);

        return $exam->end_at && $exam->end_at->lt($deadline) ? $exam->end_at->copy() : $deadline;
    }

    public function hasExpired(OnlineExamAttempt $attempt, bool $withGrace = false): bool
    {
        $expiresAt = $this->expiresAt($attempt);

        if ($expiresAt === null) {
            return false;
        }

        if ($withGrace) {
            $expiresAt = $expiresAt->copy()->addSeconds((int) config('classivo-online-exams.grace_seconds', 5));
        }

        return now()->greaterThanOrEqualTo($expiresAt);
    }

    /** Competition-rank (1,2,2,4) submitted attempts by score desc; in-progress ones stay unranked. */
    public function recomputeRanks(OnlineExam $exam): void
    {
        $attempts = $exam->attempts()
            ->whereIn('status', [OnlineExamAttempt::STATUS_SUBMITTED, OnlineExamAttempt::STATUS_AUTO_SUBMITTED])
            ->orderByDesc('score')
            ->orderBy('submitted_at')
            ->get();

        $lastScore = null;
        $lastRank = 0;

        foreach ($attempts->values() as $position => $attempt) {
            $score = round((float) $attempt->score, 2);
            $rank = ($lastScore !== null && $score === $lastScore) ? $lastRank : $position + 1;

            $attempt->forceFill(['rank' => $rank])->save();

            $lastScore = $score;
            $lastRank = $rank;
        }
    }

    /** @return array<int, int> */
    public function correctOptionIds(QuestionBank $question): array
    {
        return $question->options
            ->where('is_correct', true)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->sort()
            ->values()
            ->all();
    }

    private function isAnswerCorrect(QuestionBank $question, OnlineExamAnswer $answer): bool
    {
        if ($question->isOptionType()) {
            $selected = collect($answer->selected_options ?? [])
                ->map(fn ($id): int => (int) $id)
                ->sort()
                ->values()
                ->all();

            return $selected !== [] && $selected === $this->correctOptionIds($question);
        }

        $given = trim((string) $answer->answer_text);
        $expected = trim((string) $question->correct_answer);

        if ($expected === '') {
            return false;
        }

        if ($question->type === 'numeric') {
            return is_numeric($given) && is_numeric($expected)
                && abs((float) $given - (float) $expected) < 0.00001;
        }

        return mb_strtolower($given) === mb_strtolower($expected);
    }

    private function isBlank(OnlineExamAnswer $answer): bool
    {
        return empty($answer->selected_options) && trim((string) $answer->answer_text) === '';
    }

    /**
     * Manually grade a descriptive answer. Clamped to the question's marks in this exam;
     * the attempt is re-tallied and the exam re-ranked.
     */
    public function gradeSubjectiveAnswer(OnlineExamAnswer $answer, float $marks): void
    {
        $attempt = $answer->attempt()->first();
        $exam = $attempt->onlineExam()->first();
        $examMarks = (float) $exam->examQuestions()
            ->where('question_bank_id', $answer->question_bank_id)
            ->value('marks');

        $awarded = max(0, min($marks, $examMarks));

        $answer->forceFill([
            'marks_awarded' => $awarded,
            'is_correct' => $awarded > 0,
            'needs_review' => false,
        ])->save();

        $this->retally($attempt);

        OnlineExamAttemptGraded::dispatch($exam, $attempt->refresh());
    }

    private function retally(OnlineExamAttempt $attempt): void
    {
        $attempt->refresh();
        $exam = $attempt->onlineExam()->first();
        $answers = $attempt->answers()->get();

        $score = (float) $answers->sum(fn (OnlineExamAnswer $a): float => (float) $a->marks_awarded);

        $attempt->forceFill([
            'score' => round($score, 2),
            'correct_count' => $answers->filter(fn (OnlineExamAnswer $a): bool => $a->is_correct === true)->count(),
            'wrong_count' => $answers->filter(fn (OnlineExamAnswer $a): bool => $a->is_correct === false)->count(),
            'needs_review' => $answers->contains(fn (OnlineExamAnswer $a): bool => (bool) $a->needs_review),
            'is_passed' => round($score, 2) >= (float) $exam->pass_marks,
        ])->save();

        $this->recomputeRanks($exam);
    }

    /** Publish or withdraw the results of an exam; fires the matching event. */
    public function setPublished(OnlineExam $exam, bool $published): void
    {
        $exam->update(['is_published' => $published]);
        $exam->attempts()->update(['published' => $published]);

        $published
            ? OnlineExamResultsPublished::dispatch($exam)
            : OnlineExamResultsUnpublished::dispatch($exam);
    }

    /**
     * Ordered questions (with options) for an attempt. Shuffling is deterministic per attempt
     * so the order does not change between renders.
     *
     * @return Collection<int, QuestionBank>
     */
    public function questionsForAttempt(OnlineExamAttempt $attempt): Collection
    {
        $exam = $attempt->onlineExam()->first();
        $questions = $exam->questions()->with('options')->get();

        if ($exam->shuffle_options) {
            $questions->each(function (QuestionBank $q) use ($attempt): void {
                $q->setRelation('options', $q->options->sortBy(fn ($o): int => crc32($attempt->id.'-o-'.$o->id))->values());
            });
        }

        return $exam->shuffle_questions
            ? $questions->sortBy(fn (QuestionBank $q): int => crc32($attempt->id.'-q-'.$q->id))->values()
            : $questions->values();
    }
}
