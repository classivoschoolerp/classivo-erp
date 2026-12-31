<?php

namespace Classivo\Communication\Filament\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\HasCommunicationNavigation;
use Classivo\Communication\Models\Homework;
use Classivo\Communication\Models\HomeworkSubmission;
use Classivo\Communication\Support\Audience;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Classivo\Core\Models\Subject;
use Classivo\Students\Models\Student;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Homework report, filtered by class section, subject and date range:
 *   1. Homework-wise: total / handed in / pending / evaluated and the hand-in %.
 *   2. Student-wise (needs a class section): assigned / handed in / pending /
 *      evaluated and the average marks.
 * Each block is a public method so the page and the tests share one query path.
 *
 * @property-read Schema $form
 */
class HomeworkReport extends Page implements HasForms
{
    use HasCommunicationNavigation, InteractsWithForms;

    protected static string $navKey = 'homework_report';

    protected static ?string $navGroup = 'academic';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 13;

    protected string $view = 'classivo-communication::pages.homework-report';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function getTitle(): string
    {
        return Lang::t('nav.homework_report');
    }

    public static function canAccess(): bool
    {
        return P::can(P::HOMEWORK_REPORT);
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->form->fill([
            'from' => now()->startOfMonth()->toDateString(),
            'until' => now()->endOfMonth()->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(Lang::t('reports.filter'))->columns(4)->schema([
                Select::make('class_section_id')->label(Lang::t('fields.class_section'))->searchable()->live()
                    ->options(fn (): array => Audience::classSectionOptions()),
                Select::make('subject_id')->label(Lang::t('fields.subject_master'))->searchable()->live()
                    ->options(fn (): array => Subject::query()->orderBy('name')->pluck('name', 'id')->all()),
                DatePicker::make('from')->label(Lang::t('reports.from'))->live(),
                DatePicker::make('until')->label(Lang::t('reports.until'))->live(),
            ]),
        ]);
    }

    public function selectedClassSectionId(): ?int
    {
        return ($id = (int) ($this->data['class_section_id'] ?? 0)) > 0 ? $id : null;
    }

    private function homeworkQuery()
    {
        return Homework::query()
            ->when($this->selectedClassSectionId(), fn ($q, $id) => $q->where('class_section_id', $id))
            ->when($this->data['subject_id'] ?? null, fn ($q, $id) => $q->where('subject_id', $id))
            ->when($this->data['from'] ?? null, fn ($q, $d) => $q->whereDate('homework_date', '>=', $d))
            ->when($this->data['until'] ?? null, fn ($q, $d) => $q->whereDate('homework_date', '<=', $d));
    }

    /** @return Collection<int, array<string, mixed>> */
    public function homeworkSummary(): Collection
    {
        return $this->homeworkQuery()->with(['classSection.schoolClass', 'classSection.section', 'subject'])->orderByDesc('homework_date')->get()
            ->map(function (Homework $h): array {
                $counts = $h->submissions()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
                $total = (int) $counts->sum();
                $pending = (int) ($counts['pending'] ?? 0);

                return [
                    'title' => $h->title,
                    'class_section' => (string) $h->classSection?->name,
                    'subject' => (string) $h->subject?->name,
                    'due' => $h->submission_date?->toDateString(),
                    'total' => $total,
                    'handed_in' => $total - $pending,
                    'pending' => $pending,
                    'evaluated' => (int) ($counts['evaluated'] ?? 0),
                    'percent' => $total > 0 ? (int) round(($total - $pending) / $total * 100) : 0,
                ];
            });
    }

    /** @return Collection<int, array<string, mixed>> empty until a class section is chosen */
    public function studentSummary(): Collection
    {
        if (! ($sectionId = $this->selectedClassSectionId())) {
            return collect();
        }

        $homeworkIds = $this->homeworkQuery()->pluck('id');

        return Student::query()->where('class_section_id', $sectionId)->where('status', 'active')->orderBy('first_name')->get()
            ->map(function (Student $s) use ($homeworkIds): array {
                $rows = HomeworkSubmission::query()->where('student_id', $s->id)->whereIn('homework_id', $homeworkIds)->get();

                return [
                    'student' => $s->full_name,
                    'assigned' => $rows->count(),
                    'handed_in' => $rows->where('status', '!=', 'pending')->count(),
                    'pending' => $rows->where('status', 'pending')->count(),
                    'evaluated' => $rows->where('status', 'evaluated')->count(),
                    'average' => $rows->whereNotNull('marks_obtained')->isEmpty() ? null : round((float) $rows->whereNotNull('marks_obtained')->avg('marks_obtained'), 2),
                ];
            });
    }
}
