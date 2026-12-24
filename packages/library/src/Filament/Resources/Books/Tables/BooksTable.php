<?php

namespace Classivo\Library\Filament\Resources\Books\Tables;

use Classivo\Library\Exceptions\LibraryException;
use Classivo\Library\Models\Book;
use Classivo\Library\Models\LibraryMember;
use Classivo\Library\Services\LibraryService;
use Classivo\Library\Support\Library;
use Classivo\Library\Support\LibraryPermissions;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Book list (spec §16): cover, title, accession no, category, author, rack, qty,
 * available, issued, status — with an inline [Issue] row action that lends a copy to
 * a chosen member via {@see LibraryService}.
 */
class BooksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('category'))
            ->columns([
                ImageColumn::make('cover_path')->disk(Library::disk())->height(40),
                TextColumn::make('title')->label(__('classivo-library::library.fields.title'))->searchable()->sortable()->weight('medium'),
                TextColumn::make('book_no')->label(__('classivo-library::library.fields.book_no'))->searchable()->sortable(),
                TextColumn::make('isbn')->label(__('classivo-library::library.fields.isbn'))->searchable()->toggleable()->placeholder('—'),
                TextColumn::make('category.name')->label(__('classivo-library::library.fields.category_name'))->badge()->color('gray')->placeholder('—'),
                TextColumn::make('author')->label(__('classivo-library::library.fields.author'))->searchable()->toggleable()->placeholder('—'),
                TextColumn::make('rack_no')->label(__('classivo-library::library.fields.rack_no'))->toggleable()->placeholder('—'),
                TextColumn::make('quantity')->label(__('classivo-library::library.fields.quantity'))->sortable()->alignEnd(),
                TextColumn::make('available_qty')->label(__('classivo-library::library.fields.available_qty'))
                    ->alignEnd()
                    ->badge()
                    ->color(fn (Book $record): string => $record->available_qty > 0 ? 'success' : 'danger'),
                TextColumn::make('issued_count')->label(__('classivo-library::library.fields.issued_count'))->alignEnd()->badge()->color('warning')
                    ->state(fn (Book $record): int => $record->issued_count),
                IconColumn::make('status')->label(__('classivo-library::library.fields.status'))->boolean()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('book_category_id')->label(__('classivo-library::library.fields.book_category_id'))
                    ->relationship('category', 'name'),
                Filter::make('available')
                    ->label(__('classivo-library::library.filters.available_only'))
                    ->query(fn (Builder $query): Builder => $query->where('available_qty', '>', 0)),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('issue')
                    ->authorize(fn (): bool => LibraryPermissions::can(LibraryPermissions::ISSUE))
                    ->label(__('classivo-library::library.actions.issue'))
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('primary')
                    ->visible(fn (Book $record): bool => $record->isAvailable())
                    ->schema([
                        Select::make('library_member_id')->label(__('classivo-library::library.fields.library_member_id'))
                            ->options(fn (): array => LibraryMember::query()
                                ->where('status', 'active')
                                ->with(['student', 'staff'])
                                ->get()
                                ->mapWithKeys(fn (LibraryMember $m): array => [$m->id => $m->card_no.' — '.$m->member_name])
                                ->all())
                            ->searchable()
                            ->required(),
                        DatePicker::make('issue_date')->label(__('classivo-library::library.fields.issue_date'))->default(now())->native(false)->required(),
                        DatePicker::make('due_date')->label(__('classivo-library::library.fields.due_date'))
                            ->native(false)
                            ->helperText(__('classivo-library::library.help.due_date')),
                    ])
                    ->action(function (Book $record, array $data): void {
                        $member = LibraryMember::find($data['library_member_id']);

                        if (! $member) {
                            Notification::make()->warning()->title(__('classivo-library::library.messages.select_member'))->send();

                            return;
                        }

                        try {
                            $issue = app(LibraryService::class)->issue($record, $member, [
                                'issue_date' => $data['issue_date'] ?? null,
                                'due_date' => $data['due_date'] ?? null,
                            ]);

                            Notification::make()->success()
                                ->title(__('classivo-library::library.messages.issued_to', ['member' => $member->member_name, 'date' => $issue->due_date->format('d M Y')]))
                                ->send();
                        } catch (LibraryException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
                ViewAction::make(),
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
