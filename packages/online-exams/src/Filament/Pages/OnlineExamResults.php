<?php

namespace Classivo\OnlineExams\Filament\Pages;

use BackedEnum;
use Classivo\OnlineExams\Models\OnlineExam;
use Classivo\OnlineExams\Models\OnlineExamAnswer;
use Classivo\OnlineExams\Models\OnlineExamAttempt;
use Classivo\OnlineExams\Services\OnlineExamService;
use Classivo\OnlineExams\Support\Authorize;
use Classivo\OnlineExams\Support\L;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Results of one online exam: attempts with score, percentage, tallies, pass/fail and rank;
 * re-run auto-submit for timed-out attempts, re-rank, publish / unpublish, and manually grade
 * descriptive answers. Deep-linkable with ?exam=<id>. Every action is permission-gated.
 */
class OnlineExamResults extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?int $navigationSort = 14;

    protected string $view = 'classivo-online-exams::pages.online-exam-results';

    public ?int $examId = null;

    /** @var array<int, string> answer id => marks typed by the grader */
    public array $grades = [];

    public static function getNavigationGroup(): ?string
    {
        return L::t('nav_group');
    }

    public static function getNavigationLabel(): string
    {
        return L::t('nav_results');
    }

    public function getTitle(): string
    {
        return L::t('nav_results');
    }

    public static function canAccess(): bool
    {
        return Authorize::can('view_results');
    }

    public function mount(): void
    {
        $this->examId = request()->integer('exam') ?: null;
    }

    /** @return array<int, string> */
    public function examOptions(): array
    {
        return OnlineExam::query()->orderByDesc('id')->pluck('title', 'id')->all();
    }

    public function exam(): ?OnlineExam
    {
        return $this->examId ? OnlineExam::find($this->examId) : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function attemptRows(): array
    {
        if (! $this->examId) {
            return [];
        }

        return OnlineExamAttempt::query()
            ->where('online_exam_id', $this->examId)
            ->with('student')
            ->orderByRaw($this->rankOrderSql())
            ->orderByDesc('score')
            ->get()
            ->map(fn (OnlineExamAttempt $a): array => [
                'rank' => $a->rank ?? '-',
                'student' => $a->student?->full_name ?? '-',
                'score' => $this->num($a->score).' / '.$this->num($a->total_marks),
                'percentage' => $a->percentage().'%',
                'tally' => "{$a->correct_count} / {$a->wrong_count} / {$a->unanswered_count}",
                'result' => $a->isSubmitted() ? ($a->is_passed ? L::t('pass') : L::t('fail')) : '-',
                'status' => L::t('status.'.$a->status),
                'needs_review' => $a->needs_review,
            ])
            ->all();
    }

    /** @return Collection<int, OnlineExamAnswer> */
    public function pendingAnswers()
    {
        if (! $this->examId) {
            return collect();
        }

        return OnlineExamAnswer::query()
            ->where('needs_review', true)
            ->whereHas('attempt', fn ($q) => $q->where('online_exam_id', $this->examId))
            ->with(['attempt.student', 'question'])
            ->orderBy('id')
            ->get();
    }

    private function rankOrderSql(): string
    {
        $col = DB::getQueryGrammar()->wrap('rank');

        return "case when {$col} is null then 1 else 0 end, {$col}";
    }

    public function autoSubmitExpired(): void
    {
        abort_unless(Authorize::can('view_results'), 403);

        if (! $exam = $this->exam()) {
            return;
        }

        $count = app(OnlineExamService::class)->autoSubmitExpired($exam);

        Notification::make()->success()->title(L::t('auto_submitted_msg', ['count' => $count]))->send();
    }

    public function rerank(): void
    {
        abort_unless(Authorize::can('view_results'), 403);

        if ($exam = $this->exam()) {
            app(OnlineExamService::class)->recomputeRanks($exam);
            Notification::make()->success()->title(L::t('ranks_recomputed'))->send();
        }
    }

    public function publish(bool $state): void
    {
        abort_unless(Authorize::can('publish_results'), 403);

        if (! $exam = $this->exam()) {
            Notification::make()->warning()->title(L::t('choose_exam_first'))->send();

            return;
        }

        app(OnlineExamService::class)->setPublished($exam, $state);

        Notification::make()->success()
            ->title(L::t($state ? 'results_published_msg' : 'results_unpublished_msg'))
            ->send();
    }

    public function saveGrade(int $answerId): void
    {
        abort_unless(Authorize::can('grade'), 403);

        $answer = OnlineExamAnswer::query()
            ->whereKey($answerId)
            ->whereHas('attempt', fn ($q) => $q->where('online_exam_id', $this->examId))
            ->first();

        $marks = $this->grades[$answerId] ?? null;

        if (! $answer || ! is_numeric($marks) || (float) $marks < 0) {
            Notification::make()->danger()->title(L::t('error.invalid_marks'))->send();

            return;
        }

        app(OnlineExamService::class)->gradeSubjectiveAnswer($answer, (float) $marks);
        unset($this->grades[$answerId]);

        Notification::make()->success()->title(L::t('grade_saved'))->send();
    }

    public function num(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2), '0'), '.');
    }

    public function headline(string $s): string
    {
        return Str::headline($s);
    }
}
