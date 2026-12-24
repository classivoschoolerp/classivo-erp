<?php

namespace Classivo\Library\Filament\Resources\BookCategories\Tables;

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
 * Book categories list (spec §16): Name, Books count, Status.
 */
class BookCategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('classivo-library::library.fields.name'))->searchable()->sortable()->weight('medium'),
                TextColumn::make('description')->label(__('classivo-library::library.fields.description'))->limit(50)->placeholder('—')->toggleable(),
                TextColumn::make('books_count')->label(__('classivo-library::library.fields.books_count'))->counts('books')->badge()->color('gray'),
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
            ->defaultSort('name');
    }
}
