<?php

namespace Classivo\Library\Filament\Resources\Ebooks\Tables;

use Classivo\Library\Models\Ebook;
use Classivo\Library\Support\Library;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * eBooks list (spec §16): cover, title, category, format, downloads, status — with an
 * [Open] action linking to the file or external URL.
 */
class EbooksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('category'))
            ->columns([
                ImageColumn::make('cover_path')->disk(Library::disk())->height(40),
                TextColumn::make('title')->label(__('classivo-library::library.fields.title'))->searchable()->sortable()->weight('medium'),
                TextColumn::make('category.name')->label(__('classivo-library::library.fields.category_name'))->badge()->color('gray')->placeholder('—'),
                TextColumn::make('author')->label(__('classivo-library::library.fields.author'))->toggleable()->placeholder('—'),
                TextColumn::make('format')->label(__('classivo-library::library.fields.format'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Ebook::formatLabels()[$state] ?? ucfirst((string) $state))
                    ->placeholder('—'),
                TextColumn::make('downloads_count')->label(__('classivo-library::library.fields.downloads_count'))->alignEnd()->badge()->color('info'),
                IconColumn::make('status')->label(__('classivo-library::library.fields.status'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('book_category_id')->label(__('classivo-library::library.fields.book_category_id'))->relationship('category', 'name'),
                SelectFilter::make('format')->label(__('classivo-library::library.fields.format'))->options(Ebook::formatLabels()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label(__('classivo-library::library.actions.open'))
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('primary')
                    ->url(fn (Ebook $record): ?string => $record->file_url ?: null, shouldOpenInNewTab: true)
                    ->visible(fn (Ebook $record): bool => filled($record->file_url)),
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
            ->defaultSort('title');
    }
}
