<?php

namespace Classivo\Communication\Filament\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\HasCommunicationNavigation;
use Classivo\Communication\Models\FeedbackCampaign;
use Classivo\Communication\Models\FeedbackSubmission;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Classivo\Hr\Models\Staff;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Feedback figures: totals by status, average rating, response and resolution
 * rates, and average rating per teacher and per category. The per-teacher and
 * per-category blocks are anonymised aggregates; no individual submission shows.
 */
class FeedbackReports extends Page
{
    use HasCommunicationNavigation;

    protected static string $navKey = 'feedback_reports';

    protected static ?string $navGroup = null;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 62;

    protected string $view = 'classivo-communication::pages.feedback-reports';

    public function getTitle(): string
    {
        return Lang::t('nav.feedback_reports');
    }

    public static function canAccess(): bool
    {
        return P::can(P::FEEDBACK_REPORTS);
    }

    /** @return array<string, mixed> */
    public function stats(): array
    {
        $total = FeedbackSubmission::query()->count();
        $resolved = FeedbackSubmission::query()->where('status', 'resolved')->count();
        $withReply = FeedbackSubmission::query()->has('replies')->count();

        return [
            'total' => $total,
            'open' => FeedbackSubmission::query()->where('status', 'open')->count(),
            'in_progress' => FeedbackSubmission::query()->where('status', 'in_progress')->count(),
            'resolved' => $resolved,
            'avg_rating' => round((float) FeedbackSubmission::query()->whereNotNull('overall_rating')->avg('overall_rating'), 2),
            'response_rate' => $total > 0 ? (int) round($withReply / $total * 100) : 0,
            'resolution_rate' => $total > 0 ? (int) round($resolved / $total * 100) : 0,
            'campaigns_open' => FeedbackCampaign::query()->where('status', 'open')->count(),
            'by_teacher' => $this->byTeacher(),
            'by_category' => $this->byCategory(),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function byTeacher(): array
    {
        $rows = FeedbackSubmission::query()->where('subject_type', 'teacher')->whereNotNull('subject_id')
            ->selectRaw('subject_id, COUNT(*) as submissions, AVG(overall_rating) as avg_rating')
            ->groupBy('subject_id')->orderByDesc('avg_rating')->get();

        $staff = Staff::query()->whereIn('id', $rows->pluck('subject_id'))->get()->keyBy('id');

        return $rows->map(fn ($r): array => [
            'teacher' => $staff[$r->subject_id]->full_name ?? '#'.$r->subject_id,
            'submissions' => (int) $r->submissions,
            'avg_rating' => round((float) $r->avg_rating, 2),
        ])->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function byCategory(): array
    {
        return FeedbackSubmission::query()->whereNotNull('category')
            ->selectRaw('category, COUNT(*) as submissions, AVG(overall_rating) as avg_rating')
            ->groupBy('category')->orderByDesc('submissions')->get()
            ->map(fn ($r): array => [
                'category' => Lang::t('feedback.category.'.$r->category),
                'submissions' => (int) $r->submissions,
                'avg_rating' => round((float) $r->avg_rating, 2),
            ])->all();
    }
}
