<?php

namespace Classivo\Communication\Filament\Student\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\SelfServicePage;
use Classivo\Communication\Models\HomeworkSubmission;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** The student's own homework: what is due, what was handed in, the marks and remarks. */
class Homework extends SelfServicePage
{
    protected static string $navKey = 'student_homework';

    protected static string $panelPermission = P::PANEL_STUDENT;

    protected static ?string $slug = 'student-homework';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static ?int $navigationSort = 20;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => HomeworkSubmission::query()
                ->where('student_id', Actor::student()?->id ?? 0)
                ->whereHas('homework', fn ($q) => $q->where('status', '!=', 'draft'))
                ->with('homework'))
            ->columns([
                TextColumn::make('homework.title')->label(Lang::t('fields.title'))->weight('medium')->wrap(),
                TextColumn::make('homework.subject.name')->label(Lang::t('fields.subject_master')),
                TextColumn::make('homework.submission_date')->label(Lang::t('fields.submission_date'))->date(),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('submission_status.'.$state))
                    ->color(fn (?string $state): string => HomeworkSubmission::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('marks_obtained')->label(Lang::t('fields.marks'))->placeholder('-'),
                TextColumn::make('remarks')->label(Lang::t('fields.remarks'))->placeholder('-')->limit(60)->wrap(),
            ])
            ->filters([
                SelectFilter::make('status')->label(Lang::t('fields.status'))
                    ->options(fn (): array => collect(HomeworkSubmission::STATUSES)->mapWithKeys(fn ($s) => [$s => Lang::t('submission_status.'.$s)])->all()),
            ])
            ->recordActions([
                Action::make('submit')->label(Lang::t('actions.hand_in'))->icon(Heroicon::OutlinedPaperAirplane)
                    ->visible(fn (HomeworkSubmission $r): bool => ! $r->isLockedForResubmission() && $r->homework?->status === 'published')
                    ->schema([Textarea::make('content')->label(Lang::t('fields.your_answer'))->required()->rows(4)])
                    ->action(function (HomeworkSubmission $record, array $data): void {
                        // Only the owner may hand in, and only once.
                        abort_unless($record->student_id === Actor::student()?->id && ! $record->isLockedForResubmission(), 403);

                        $record->submit($data['content']);
                    }),
            ])
            ->defaultSort('id', 'desc');
    }
}
