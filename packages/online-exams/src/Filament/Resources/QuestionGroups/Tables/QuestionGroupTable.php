<?php

namespace Classivo\OnlineExams\Filament\Resources\QuestionGroups\Tables;

use Classivo\OnlineExams\Support\L;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class QuestionGroupTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('questions'))
            ->columns([
                TextColumn::make('name')->label(L::t('group_name'))->searchable()->sortable()->weight('medium'),
                TextColumn::make('questions_count')->label(L::t('questions'))->badge()->color('info'),
                TextColumn::make('description')->label(L::t('description'))->limit(50)->placeholder('-')->toggleable(),
                IconColumn::make('status')->label(L::t('active'))->boolean(),
            ])
            ->filters([TrashedFilter::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make(), ForceDeleteBulkAction::make(), RestoreBulkAction::make()]),
            ])
            ->defaultSort('name');
    }
}
