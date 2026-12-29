<?php

namespace Classivo\OnlineExams\Filament\Resources\QuestionBanks\Tables;

use Classivo\Core\Models\Subject;
use Classivo\OnlineExams\Filament\Imports\QuestionBankImporter;
use Classivo\OnlineExams\Models\QuestionBank;
use Classivo\OnlineExams\Models\QuestionGroup;
use Classivo\OnlineExams\Models\QuestionLevel;
use Classivo\OnlineExams\Support\Authorize;
use Classivo\OnlineExams\Support\L;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\ImportAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class QuestionBankTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['subject', 'group', 'level']))
            ->columns([
                TextColumn::make('question_text')
                    ->label(L::t('question'))
                    ->formatStateUsing(fn (?string $state): string => (string) str(strip_tags((string) $state))->limit(60))
                    ->wrap()
                    ->searchable(),
                TextColumn::make('type')
                    ->label(L::t('question_type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => QuestionBank::typeOptions()[$state] ?? $state)
                    ->color('info'),
                TextColumn::make('subject.name')->label(L::t('subject'))->placeholder('-')->toggleable(),
                TextColumn::make('group.name')->label(L::t('group'))->badge()->placeholder('-')->toggleable(),
                TextColumn::make('level.name')->label(L::t('level'))->badge()->color('warning')->placeholder('-'),
                TextColumn::make('marks')->label(L::t('marks'))->numeric()->sortable(),
                IconColumn::make('status')->label(L::t('active'))->boolean()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('subject_id')->label(L::t('subject'))
                    ->options(fn (): array => Subject::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('type')->label(L::t('question_type'))->options(QuestionBank::typeOptions()),
                SelectFilter::make('question_group_id')->label(L::t('group'))
                    ->options(fn (): array => QuestionGroup::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('question_level_id')->label(L::t('level'))
                    ->options(fn (): array => QuestionLevel::query()->orderBy('order')->pluck('name', 'id')->all()),
                TernaryFilter::make('status')->label(L::t('active')),
                TrashedFilter::make(),
            ])
            ->headerActions([
                ImportAction::make()
                    ->importer(QuestionBankImporter::class)
                    ->label(L::t('import_csv'))
                    ->visible(fn (): bool => Authorize::can('manage_questions')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make(), ForceDeleteBulkAction::make(), RestoreBulkAction::make()]),
            ])
            ->defaultSort('id', 'desc');
    }
}
