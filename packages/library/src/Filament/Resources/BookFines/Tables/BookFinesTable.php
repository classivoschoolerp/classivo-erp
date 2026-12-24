<?php

namespace Classivo\Library\Filament\Resources\BookFines\Tables;

use Classivo\Library\Support\Library;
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

/**
 * Fine rules list (spec §16 Settings).
 */
class BookFinesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('classivo-library::library.fields.name'))->searchable()->weight('medium'),
                TextColumn::make('fine_per_day')->label(__('classivo-library::library.fields.fine_per_day'))->money(Library::currency()),
                TextColumn::make('issue_duration_days')->label(__('classivo-library::library.fields.issue_duration_days'))->alignEnd(),
                TextColumn::make('grace_days')->label(__('classivo-library::library.fields.grace_days'))->alignEnd(),
                TextColumn::make('max_books')->label(__('classivo-library::library.fields.max_books'))->alignEnd(),
                TextColumn::make('renewal_limit')->label(__('classivo-library::library.fields.renewal_limit'))->alignEnd(),
                IconColumn::make('status')->label(__('classivo-library::library.fields.status'))->boolean(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('id');
    }
}
