<?php

namespace Classivo\OnlineExams\Filament\Student\Pages;

use BackedEnum;
use Classivo\OnlineExams\Filament\Student\Concerns\ResolvesStudent;
use Classivo\OnlineExams\Models\OnlineExam;
use Classivo\OnlineExams\Models\OnlineExamAttempt;
use Classivo\OnlineExams\Models\QuestionBank;
use Classivo\OnlineExams\Services\OnlineExamService;
use Classivo\OnlineExams\Support\Authorize;
use Classivo\OnlineExams\Support\L;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use RuntimeException;

/**
 * The exam-taking screen: sticky countdown, question palette (answered / marked for review /
 * not answered), Save & Next, Mark for Review, Clear, double-confirmed Submit. The server is
 * the clock: every action re-checks the deadline, and when it has passed the attempt is
 * auto-submitted and graded. Student, exam and attempt ids come from the session or are
 * locked; nothing the browser sends can point at another student's attempt.
 */
class TakeOnlineExam extends Page
{
    use ResolvesStudent;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static ?string $slug = 'online-exams/take';

    protected string $view = 'classivo-online-exams::student.take-online-exam';

    #[Locked]
    public ?int $examId = null;

    #[Locked]
    public ?int $attemptId = null;

    public int $current = 0;

    /** @var array<int, array{options: array<int, int|string>, text: ?string, review: bool}> */
    public array $responses = [];

    public bool $expired = false;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return Authorize::can('take');
    }

    public function getTitle(): string
    {
        return L::t('take_exam');
    }

    public function mount(): void
    {
        $student = $this->currentStudent();
        abort_unless($student !== null, 403);

        $exam = OnlineExam::query()->where('status', true)->find(request()->integer('exam'));
        abort_unless($exam !== null && app(OnlineExamService::class)->isEligible($exam, $student), 404);

        $this->examId = $exam->id;

        // Resume an in-progress attempt; close it first if its time already ran out.
        $attempt = $exam->attempts()
            ->where('student_id', $student->id)
            ->where('status', OnlineExamAttempt::STATUS_IN_PROGRESS)
            ->latest('id')
            ->first();

        if ($attempt) {
            $this->attemptId = $attempt->id;
            $this->enforceDeadline();
            $this->loadResponses();
        }
    }

    #[Computed]
    public function exam(): ?OnlineExam
    {
        return $this->examId ? OnlineExam::find($this->examId) : null;
    }

    /** The attempt, only when it belongs to the signed-in student. */
    #[Computed]
    public function attempt(): ?OnlineExamAttempt
    {
        if (! $this->attemptId || ! $student = $this->currentStudent()) {
            return null;
        }

        return OnlineExamAttempt::query()
            ->where('student_id', $student->id)
            ->where('online_exam_id', $this->examId)
            ->find($this->attemptId);
    }

    /** @return Collection<int, QuestionBank> */
    #[Computed]
    public function questions(): Collection
    {
        $attempt = $this->attempt;

        return $attempt ? app(OnlineExamService::class)->questionsForAttempt($attempt) : collect();
    }

    /** The student's most recent finished attempt of this exam (for the intro screen). */
    #[Computed]
    public function lastFinished(): ?OnlineExamAttempt
    {
        $student = $this->currentStudent();

        return $student && $this->examId
            ? OnlineExamAttempt::query()
                ->where('student_id', $student->id)
                ->where('online_exam_id', $this->examId)
                ->whereIn('status', [OnlineExamAttempt::STATUS_SUBMITTED, OnlineExamAttempt::STATUS_AUTO_SUBMITTED])
                ->latest('id')
                ->first()
            : null;
    }

    public function startAttempt(): void
    {
        $student = $this->currentStudent();
        $exam = $this->exam;

        if (! $student || ! $exam) {
            return;
        }

        try {
            $attempt = app(OnlineExamService::class)->startAttempt($exam, $student);
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        $this->attemptId = $attempt->id;
        $this->current = 0;
        $this->expired = false;
        $this->resetComputed();
        $this->loadResponses();
    }

    protected function resetComputed(): void
    {
        unset($this->attempt, $this->questions, $this->lastFinished);
    }

    protected function loadResponses(): void
    {
        $attempt = $this->attempt;

        if (! $attempt) {
            return;
        }

        $saved = $attempt->answers()->get()->keyBy('question_bank_id');

        $this->responses = $this->questions->mapWithKeys(function (QuestionBank $q) use ($saved): array {
            $answer = $saved->get($q->id);

            return [$q->id => [
                'options' => array_values($answer?->selected_options ?? []),
                'text' => $answer?->answer_text,
                'review' => (bool) ($answer?->is_marked_for_review ?? false),
            ]];
        })->all();
    }

    /** True (and the attempt closed) when the deadline has passed. */
    protected function enforceDeadline(): bool
    {
        $attempt = $this->attempt;

        if (! $attempt || $attempt->isSubmitted()) {
            return false;
        }

        $service = app(OnlineExamService::class);

        if (! $service->hasExpired($attempt)) {
            return false;
        }

        $this->saveCurrent();
        $service->submitAttempt($attempt, auto: true);
        $this->expired = true;
        $this->resetComputed();

        Notification::make()->warning()->title(L::t('time_up'))->send();

        return true;
    }

    public function saveCurrent(): void
    {
        $attempt = $this->attempt;
        $question = $this->questions->get($this->current);

        if (! $attempt || ! $question || $attempt->isSubmitted()) {
            return;
        }

        $state = $this->responses[$question->id] ?? ['options' => [], 'text' => null, 'review' => false];

        app(OnlineExamService::class)->saveAnswer(
            $attempt,
            $question,
            array_map('intval', (array) ($state['options'] ?? [])),
            isset($state['text']) ? mb_substr((string) $state['text'], 0, 20000) : null,
            (bool) ($state['review'] ?? false),
        );
    }

    public function saveAndNext(): void
    {
        if ($this->enforceDeadline()) {
            return;
        }

        $this->saveCurrent();
        $this->current = min($this->current + 1, max(0, $this->questions->count() - 1));
    }

    public function markForReviewAndNext(): void
    {
        if ($question = $this->questions->get($this->current)) {
            $this->responses[$question->id]['review'] = true;
        }

        $this->saveAndNext();
    }

    public function clearResponse(): void
    {
        if ($question = $this->questions->get($this->current)) {
            $this->responses[$question->id] = ['options' => [], 'text' => null, 'review' => false];
        }
    }

    public function previous(): void
    {
        if ($this->enforceDeadline()) {
            return;
        }

        $this->saveCurrent();
        $this->current = max(0, $this->current - 1);
    }

    public function goTo(int $index): void
    {
        if ($this->enforceDeadline()) {
            return;
        }

        $this->saveCurrent();
        $this->current = max(0, min($index, $this->questions->count() - 1));
    }

    public function submit(): void
    {
        $attempt = $this->attempt;

        if (! $attempt || $attempt->isSubmitted()) {
            return;
        }

        $this->saveCurrent();
        app(OnlineExamService::class)->submitAttempt($attempt);
        $this->resetComputed();

        Notification::make()->success()->title(L::t('exam_submitted'))->send();
    }

    /** Timer poll / zero-hit: auto-submit once the time is up. */
    public function checkTimeout(): void
    {
        $this->enforceDeadline();
    }

    public function remainingSeconds(): int
    {
        $attempt = $this->attempt;

        if (! $attempt || $attempt->isSubmitted()) {
            return 0;
        }

        $expiresAt = app(OnlineExamService::class)->expiresAt($attempt);

        return $expiresAt ? max(0, (int) now()->diffInSeconds($expiresAt, false)) : 0;
    }

    public function num(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2), '0'), '.');
    }

    /** Result is visible once published (immediately, unless the exam holds results back). */
    public function canSeeResult(?OnlineExamAttempt $attempt): bool
    {
        return $attempt !== null && $attempt->isSubmitted() && $attempt->published;
    }

    /**
     * The answer key (correct options) is shown only when the exam allows it and the
     * student cannot sit it again: every allowed attempt is used or the window closed.
     * Otherwise a throwaway first attempt would reveal the answers for the retake.
     */
    public function canSeeAnswerKey(?OnlineExamAttempt $attempt): bool
    {
        $exam = $this->exam();

        if (! $this->canSeeResult($attempt) || ! $exam?->show_correct_answers) {
            return false;
        }

        $used = OnlineExamAttempt::query()
            ->where('online_exam_id', $exam->id)
            ->where('student_id', $attempt->student_id)
            ->count();

        return $used >= max(1, (int) $exam->attempts_allowed) || ! $exam->isWithinWindow();
    }
}
