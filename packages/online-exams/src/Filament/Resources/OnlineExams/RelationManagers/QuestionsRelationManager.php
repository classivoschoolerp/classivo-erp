<?php

namespace Classivo\OnlineExams\Filament\Resources\OnlineExams\RelationManagers;

use Classivo\Core\Models\Subject;
use Classivo\OnlineExams\Models\OnlineExam;
use Classivo\OnlineExams\Models\QuestionBank;
use Classivo\OnlineExams\Models\QuestionGroup;
use Classivo\OnlineExams\Models\QuestionLevel;
use Classivo\OnlineExams\Services\OnlineExamService;
use Classivo\OnlineExams\Support\Authorize;
use Classivo\OnlineExams\Support\L;
use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** "Manage questions": attach bank questions (with per-exam marks) or pull N random ones. */
class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedQueueList;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return L::t('questions');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Authorize::can('manage_exams');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('question_text')
            ->columns([
                TextColumn::make('pivot.order')->label('#')->sortable(),
                TextColumn::make('question_text')
                    ->label(L::t('question'))
                    ->formatStateUsing(fn (?string $state): string => (string) str(strip_tags((string) $state))->limit(70))
                    ->wrap(),
                TextColumn::make('type')->label(L::t('question_type'))->badge()
                    ->formatStateUsing(fn (string $state): string => QuestionBank::typeOptions()[$state] ?? $state)
                    ->color('info'),
                TextColumn::make('level.name')->label(L::t('level'))->badge()->color('warning')->placeholder('-'),
                TextColumn::make('pivot.marks')->label(L::t('marks'))->numeric(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label(L::t('add_question'))
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['question_text'])
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        TextInput::make('marks')->numeric()->default(1)->minValue(0)->label(L::t('marks_this_exam')),
                    ])
                    ->after(fn (RelationManager $livewire) => app(OnlineExamService::class)->syncTotalMarks($livewire->getOwnerRecord())),
                Action::make('addRandom')
                    ->label(L::t('add_random'))
                    ->icon('heroicon-o-sparkles')
                    ->schema([
                        Select::make('subject_id')->label(L::t('subject'))
                            ->options(fn (): array => Subject::query()->orderBy('name')->pluck('name', 'id')->all())->searchable(),
                        Select::make('question_group_id')->label(L::t('group'))
                            ->options(fn (): array => QuestionGroup::query()->orderBy('name')->pluck('name', 'id')->all())->searchable(),
                        Select::make('question_level_id')->label(L::t('level'))
                            ->options(fn (): array => QuestionLevel::query()->orderBy('order')->pluck('name', 'id')->all())->searchable(),
                        TextInput::make('count')->label(L::t('number_of_questions'))->numeric()->default(5)->minValue(1)->required(),
                        TextInput::make('marks')->label(L::t('marks_each_optional'))->numeric()->minValue(0),
                    ])
                    ->action(function (array $data, RelationManager $livewire): void {
                        abort_unless(Authorize::can('manage_exams'), 403);

                        /** @var OnlineExam $exam */
                        $exam = $livewire->getOwnerRecord();
                        $added = app(OnlineExamService::class)->attachRandomFromBank($exam, [[
                            'subject_id' => $data['subject_id'] ?? null,
                            'question_group_id' => $data['question_group_id'] ?? null,
                            'question_level_id' => $data['question_level_id'] ?? null,
                            'count' => (int) $data['count'],
                            'marks' => $data['marks'] ?? null,
                        ]]);

                        Notification::make()->success()
                            ->title($added > 0 ? L::t('questions_added', ['count' => $added]) : L::t('no_matching_questions'))
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('marks')
                    ->label(L::t('marks'))
                    ->icon('heroicon-o-pencil')
                    ->schema([TextInput::make('marks')->numeric()->minValue(0)->required()])
                    ->fillForm(fn (QuestionBank $record): array => ['marks' => $record->pivot->marks])
                    ->action(function (array $data, QuestionBank $record, RelationManager $livewire): void {
                        abort_unless(Authorize::can('manage_exams'), 403);
                        $livewire->getOwnerRecord()->questions()->updateExistingPivot($record->id, ['marks' => $data['marks']]);
                        app(OnlineExamService::class)->syncTotalMarks($livewire->getOwnerRecord());
                    }),
                DetachAction::make()
                    ->after(fn (RelationManager $livewire) => app(OnlineExamService::class)->syncTotalMarks($livewire->getOwnerRecord())),
            ])
            ->defaultSort('online_exam_questions.order');
    }
}
