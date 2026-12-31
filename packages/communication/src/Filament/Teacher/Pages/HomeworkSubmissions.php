<?php

namespace Classivo\Communication\Filament\Teacher\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\SelfServicePage;
use Classivo\Communication\Models\HomeworkSubmission;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** What students handed in for the teacher's homework; evaluate it with marks and remarks. */
class HomeworkSubmissions extends SelfServicePage
{
    protected static string $navKey = 'teacher_submissions';

    protected static string $panelPermission = P::PANEL_TEACHER;

    protected static ?string $slug = 'teacher-homework-submissions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 21;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => HomeworkSubmission::query()->whereHas('homework', fn ($q) => $q
                ->where('created_by', auth()->id())
                ->orWhereIn('class_section_id', Actor::teacherSectionIds() ?: [0])))
            ->columns([
                TextColumn::make('homework.title')->label(Lang::t('nav.homework'))->searchable()->limit(40),
                TextColumn::make('student.first_name')->label(Lang::t('fields.student'))
                    ->formatStateUsing(fn ($state, HomeworkSubmission $r): string => (string) $r->student?->full_name),
                TextColumn::make('submitted_at')->label(Lang::t('fields.submitted_at'))->dateTime()->placeholder('-'),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('submission_status.'.$state))
                    ->color(fn (?string $state): string => HomeworkSubmission::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('marks_obtained')->label(Lang::t('fields.marks'))->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')->label(Lang::t('fields.status'))
                    ->options(fn (): array => collect(HomeworkSubmission::STATUSES)->mapWithKeys(fn ($s) => [$s => Lang::t('submission_status.'.$s)])->all()),
            ])
            ->recordActions([
                Action::make('evaluate')->label(Lang::t('actions.evaluate'))->icon(Heroicon::OutlinedCheckBadge)->color('success')
                    ->visible(fn (HomeworkSubmission $record): bool => $record->isSubmitted())
                    ->authorize(fn (): bool => P::can(P::HOMEWORK_EVALUATE))
                    ->schema([
                        TextInput::make('marks')->label(Lang::t('fields.marks'))->numeric()->minValue(0)
                            ->maxValue(fn (HomeworkSubmission $record): ?float => $record->homework?->maxMarksValue()),
                        Textarea::make('remarks')->label(Lang::t('fields.remarks'))->rows(2),
                    ])
                    ->fillForm(fn (HomeworkSubmission $record): array => ['marks' => $record->marks_obtained, 'remarks' => $record->remarks])
                    ->action(fn (HomeworkSubmission $record, array $data) => $record->evaluate($data['marks'] ?? null, $data['remarks'] ?? null, auth()->id())),
            ])
            ->defaultSort('id', 'desc');
    }
}
