<?php

namespace Classivo\OnlineExams\Filament\Guardian\Pages;

use BackedEnum;
use Classivo\OnlineExams\Models\OnlineExamAttempt;
use Classivo\OnlineExams\Support\Authorize;
use Classivo\OnlineExams\Support\L;
use Classivo\Students\Models\Guardian;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Read-only: published, submitted online exam results of the signed-in guardian's children
 * (guardians.user_id, linked to students through student_guardian). Nothing is editable and
 * unpublished results are never shown.
 */
class ChildOnlineExamResults extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?string $slug = 'child-online-exam-results';

    protected static ?int $navigationSort = 50;

    protected string $view = 'classivo-online-exams::guardian.child-online-exam-results';

    public static function getNavigationLabel(): string
    {
        return L::t('nav_child_results');
    }

    public function getTitle(): string
    {
        return L::t('nav_child_results');
    }

    public static function canAccess(): bool
    {
        return Authorize::can('view_child_results');
    }

    /** @return Collection<int, OnlineExamAttempt> */
    public function attempts(): Collection
    {
        if (! auth()->id()) {
            return collect();
        }

        $studentIds = Guardian::query()
            ->where('user_id', auth()->id())
            ->with('students:id')
            ->get()
            ->flatMap(fn (Guardian $g) => $g->students->pluck('id'))
            ->unique()
            ->all();

        if ($studentIds === []) {
            return collect();
        }

        return OnlineExamAttempt::query()
            ->whereIn('student_id', $studentIds)
            ->where('published', true)
            ->whereIn('status', [OnlineExamAttempt::STATUS_SUBMITTED, OnlineExamAttempt::STATUS_AUTO_SUBMITTED])
            ->with(['student', 'onlineExam'])
            ->orderByDesc('submitted_at')
            ->get();
    }

    public function num(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2), '0'), '.');
    }
}
