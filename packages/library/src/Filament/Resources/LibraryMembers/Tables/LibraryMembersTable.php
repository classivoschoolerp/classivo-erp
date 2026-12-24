<?php

namespace Classivo\Library\Filament\Resources\LibraryMembers\Tables;

use Classivo\Core\Models\ClassSection;
use Classivo\Library\Models\LibraryMember;
use Classivo\Library\Support\Library;
use Classivo\Library\Support\LibraryPermissions;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Library members list (spec §16): card no, member name, type, books issued, max,
 * expiry, status. A header action enrols every active student of a chosen class as a member.
 */
class LibraryMembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['student', 'staff'])->withCount('activeIssues'))
            ->columns([
                TextColumn::make('card_no')->label(__('classivo-library::library.fields.card_no'))->searchable()->sortable()->weight('medium'),
                TextColumn::make('member_name')->label(__('classivo-library::library.fields.member_name'))
                    ->state(fn (LibraryMember $record): string => $record->member_name)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereHas('student', fn (Builder $q) => $q->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))
                        ->orWhereHas('staff', fn (Builder $q) => $q->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))),
                TextColumn::make('member_type_label')->label(__('classivo-library::library.fields.member_type_label'))
                    ->badge()
                    ->color(fn (LibraryMember $record): string => $record->student_id ? 'info' : 'warning')
                    ->state(fn (LibraryMember $record): string => $record->member_type_label),
                TextColumn::make('active_issues_count')->label(__('classivo-library::library.fields.active_issues_count'))->badge()->color('warning')->alignEnd(),
                TextColumn::make('max_books')->label(__('classivo-library::library.fields.max_books'))->alignEnd(),
                TextColumn::make('expiry_date')->label(__('classivo-library::library.fields.expiry_date'))->date()->placeholder('—'),
                TextColumn::make('status')->label(__('classivo-library::library.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => LibraryMember::statusLabels()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => $state === 'active' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('classivo-library::library.fields.status'))->options(LibraryMember::statusLabels()),
                TrashedFilter::make(),
            ])
            ->headerActions([
                Action::make('addClassAsMembers')
                    ->authorize(fn (): bool => LibraryPermissions::can(LibraryPermissions::MEMBERS_CREATE))
                    ->label(__('classivo-library::library.actions.add_class'))
                    ->icon('heroicon-o-user-plus')
                    ->color('gray')
                    ->schema([
                        Select::make('class_section_id')->label(__('classivo-library::library.fields.class_section_id'))
                            ->options(fn (): array => ClassSection::query()
                                ->with(['schoolClass', 'section'])
                                ->get()
                                ->mapWithKeys(fn (ClassSection $cs): array => [$cs->id => $cs->name])
                                ->all())
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $students = Library::studentModel()::query()
                            ->where('class_section_id', $data['class_section_id'])
                            ->where('status', 'active')
                            ->get();

                        $created = 0;

                        foreach ($students as $student) {
                            $member = LibraryMember::firstOrCreate(
                                ['school_id' => current_school_id(), 'student_id' => $student->id],
                                ['status' => 'active', 'max_books' => 3],
                            );

                            if ($member->wasRecentlyCreated) {
                                $created++;
                            }
                        }

                        Notification::make()->success()
                            ->title(__('classivo-library::library.messages.enrolled', ['created' => $created, 'total' => $students->count()]))
                            ->send();
                    }),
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
            ->defaultSort('card_no');
    }
}
