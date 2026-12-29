<?php

namespace Classivo\OnlineExams\Filament\Resources\OnlineExams\Tables;

use Classivo\Core\Models\SchoolClass;
use Classivo\OnlineExams\Filament\Pages\OnlineExamResults;
use Classivo\OnlineExams\Models\OnlineExam;
use Classivo\OnlineExams\Services\OnlineExamService;
use Classivo\OnlineExams\Support\Authorize;
use Classivo\OnlineExams\Support\L;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OnlineExamTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['schoolClass', 'subject'])
                ->withCount(['examQuestions', 'attempts']))
            ->columns([
                TextColumn::make('title')->label(L::t('exam_title'))->searchable()->sortable()->weight('medium')->wrap(),
                TextColumn::make('schoolClass.name')->label(L::t('class'))->placeholder(L::t('all'))->toggleable(),
                TextColumn::make('subject.name')->label(L::t('subject'))->placeholder('-')->toggleable(),
                TextColumn::make('start_at')->label(L::t('start_at'))->dateTime('d M Y H:i')->placeholder('-')->sortable(),
                TextColumn::make('end_at')->label(L::t('end_at'))->dateTime('d M Y H:i')->placeholder('-')->toggleable(),
                TextColumn::make('duration_minutes')->label(L::t('duration_minutes'))->suffix(' min')->toggleable(),
                TextColumn::make('exam_questions_count')->label(L::t('questions'))->badge()->color('info'),
                TextColumn::make('total_marks')->label(L::t('total_marks'))->numeric()->toggleable(),
                TextColumn::make('pass_marks')->label(L::t('pass_marks'))->numeric()->toggleable(),
                TextColumn::make('attempts_count')->label(L::t('attempts'))->badge()->color('gray'),
                IconColumn::make('is_published')->label(L::t('results_published'))->boolean(),
                IconColumn::make('status')->label(L::t('open_to_students'))->boolean()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('class_id')->label(L::t('class'))
                    ->options(fn (): array => SchoolClass::query()->orderBy('numeric_order')->pluck('name', 'id')->all()),
                TernaryFilter::make('is_published')->label(L::t('results_published')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('results')
                        ->label(L::t('results'))
                        ->icon('heroicon-o-trophy')
                        ->visible(fn (): bool => Authorize::can('view_results'))
                        ->url(fn (OnlineExam $record): string => OnlineExamResults::getUrl(['exam' => $record->id])),
                    Action::make('questionPaper')
                        ->label(L::t('question_paper'))
                        ->icon('heroicon-o-document-text')
                        ->url(fn (OnlineExam $record): string => route('classivo-online-exams.question-paper', ['onlineExam' => $record->id]), shouldOpenInNewTab: true),
                    Action::make('answerKey')
                        ->label(L::t('answer_key'))
                        ->icon('heroicon-o-key')
                        ->url(fn (OnlineExam $record): string => route('classivo-online-exams.answer-key', ['onlineExam' => $record->id]), shouldOpenInNewTab: true),
                    Action::make('publish')
                        ->label(L::t('publish_results'))
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->requiresConfirmation()
                        ->visible(fn (OnlineExam $record): bool => ! $record->is_published && Authorize::can('publish_results'))
                        ->action(function (OnlineExam $record): void {
                            abort_unless(Authorize::can('publish_results'), 403);
                            app(OnlineExamService::class)->setPublished($record, true);
                            Notification::make()->success()->title(L::t('results_published_msg'))->send();
                        }),
                    Action::make('unpublish')
                        ->label(L::t('unpublish_results'))
                        ->icon('heroicon-o-lock-closed')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->visible(fn (OnlineExam $record): bool => $record->is_published && Authorize::can('publish_results'))
                        ->action(function (OnlineExam $record): void {
                            abort_unless(Authorize::can('publish_results'), 403);
                            app(OnlineExamService::class)->setPublished($record, false);
                            Notification::make()->success()->title(L::t('results_unpublished_msg'))->send();
                        }),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make(), ForceDeleteBulkAction::make(), RestoreBulkAction::make()]),
            ])
            ->defaultSort('id', 'desc');
    }
}
