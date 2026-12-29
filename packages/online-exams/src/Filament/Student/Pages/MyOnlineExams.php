<?php

namespace Classivo\OnlineExams\Filament\Student\Pages;

use BackedEnum;
use Classivo\OnlineExams\Filament\Student\Concerns\ResolvesStudent;
use Classivo\OnlineExams\Models\OnlineExam;
use Classivo\OnlineExams\Models\OnlineExamAttempt;
use Classivo\OnlineExams\Services\OnlineExamService;
use Classivo\OnlineExams\Support\Authorize;
use Classivo\OnlineExams\Support\L;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/** Student panel: the online exams open to the student's class, with attempt status and results. */
class MyOnlineExams extends Page
{
    use ResolvesStudent;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static ?string $slug = 'online-exams';

    protected static ?int $navigationSort = 50;

    protected string $view = 'classivo-online-exams::student.my-online-exams';

    public static function getNavigationLabel(): string
    {
        return L::t('nav_my_exams');
    }

    public function getTitle(): string
    {
        return L::t('nav_my_exams');
    }

    public static function canAccess(): bool
    {
        return Authorize::can('take');
    }

    /** @return Collection<int, array<string, mixed>> */
    public function rows(): Collection
    {
        $student = $this->currentStudent();

        if (! $student) {
            return collect();
        }

        $service = app(OnlineExamService::class);

        $exams = OnlineExam::query()
            ->where('status', true)
            ->with('subject')
            ->orderByDesc('start_at')
            ->get()
            ->filter(fn (OnlineExam $e): bool => $service->isEligible($e, $student));

        $attempts = OnlineExamAttempt::query()
            ->where('student_id', $student->id)
            ->whereIn('online_exam_id', $exams->pluck('id'))
            ->orderBy('id')
            ->get()
            ->groupBy('online_exam_id');

        return $exams->map(function (OnlineExam $exam) use ($attempts): array {
            $mine = $attempts->get($exam->id, collect());
            $inProgress = $mine->firstWhere('status', OnlineExamAttempt::STATUS_IN_PROGRESS);
            $last = $mine->last(fn (OnlineExamAttempt $a): bool => $a->isSubmitted());

            return [
                'exam' => $exam,
                'in_progress' => (bool) $inProgress,
                'last' => $last,
                'can_start' => $inProgress || ($exam->isWithinWindow() && $mine->count() < max(1, (int) $exam->attempts_allowed)),
                'url' => TakeOnlineExam::getUrl(['exam' => $exam->id]),
            ];
        })->values();
    }
}
