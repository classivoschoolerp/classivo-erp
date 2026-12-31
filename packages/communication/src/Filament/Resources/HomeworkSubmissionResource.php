<?php

namespace Classivo\Communication\Filament\Resources;

use BackedEnum;
use Classivo\Communication\Filament\Resources\Pages\ManageHomeworkSubmissions;
use Classivo\Communication\Models\HomeworkSubmission;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Submissions of every homework: see who handed in and evaluate the work. */
class HomeworkSubmissionResource extends CommunicationResource
{
    protected static string $permissionPrefix = 'homework';

    protected static string $navKey = 'homework_submissions';

    protected static ?string $navGroup = 'academic';

    protected static ?string $model = HomeworkSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 12;

    protected static function permissionFor(string $action): ?string
    {
        return in_array($action, ['viewAny', 'view'], true) ? 'homework.view' : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('homework.title')->label(Lang::t('nav.homework'))->searchable()->limit(40),
                TextColumn::make('student.first_name')->label(Lang::t('fields.student'))
                    ->formatStateUsing(fn ($state, HomeworkSubmission $record): string => (string) $record->student?->full_name),
                TextColumn::make('submitted_at')->label(Lang::t('fields.submitted_at'))->dateTime()->placeholder('-')->sortable(),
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

    public static function getPages(): array
    {
        return ['index' => ManageHomeworkSubmissions::route('/')];
    }
}
