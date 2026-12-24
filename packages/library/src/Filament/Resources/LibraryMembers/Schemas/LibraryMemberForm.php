<?php

namespace Classivo\Library\Filament\Resources\LibraryMembers\Schemas;

use Classivo\Library\Models\LibraryMember;
use Classivo\Library\Support\Library;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

/**
 * Library member form (spec §16 "Add Library Member"): member type (Student / Staff),
 * the person, card number (auto when blank), max books, membership dates and status.
 */
class LibraryMemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('classivo-library::library.sections.membership'))
                    ->columns(2)
                    ->schema([
                        Radio::make('member_type')->label(__('classivo-library::library.fields.member_type'))
                            ->options(['student' => __('classivo-library::library.enums.member.student'), 'staff' => __('classivo-library::library.enums.member.staff')])
                            ->default('student')
                            ->inline()
                            ->dehydrated(false)
                            ->live()
                            ->afterStateUpdated(function (string $state, Set $set): void {
                                if ($state === 'student') {
                                    $set('staff_id', null);
                                } else {
                                    $set('student_id', null);
                                }
                            })
                            ->formatStateUsing(fn ($state, ?LibraryMember $record): string => $record?->staff_id ? 'staff' : 'student'),
                        TextInput::make('card_no')->label(__('classivo-library::library.fields.card_no'))
                            ->maxLength(255)
                            ->helperText(__('classivo-library::library.help.card_no')),
                        Select::make('student_id')->label(__('classivo-library::library.fields.student_id'))
                            ->options(fn (): array => Library::studentModel()::query()
                                ->where('status', 'active')
                                ->orderBy('first_name')
                                ->get()
                                ->mapWithKeys(fn ($s): array => [$s->id => $s->full_name.' ('.$s->admission_no.')'])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->required(fn (Get $get): bool => $get('member_type') !== 'staff')
                            ->visible(fn (Get $get): bool => $get('member_type') !== 'staff'),
                        Select::make('staff_id')->label(__('classivo-library::library.fields.staff_id'))
                            ->options(fn (): array => Library::staffModel()::query()
                                ->where('status', 'active')
                                ->orderBy('first_name')
                                ->get()
                                ->mapWithKeys(fn ($s): array => [$s->id => $s->full_name.' ('.$s->employee_id.')'])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->required(fn (Get $get): bool => $get('member_type') === 'staff')
                            ->visible(fn (Get $get): bool => $get('member_type') === 'staff'),
                        TextInput::make('max_books')->label(__('classivo-library::library.fields.max_books'))
                            ->numeric()
                            ->minValue(1)
                            ->default(3)
                            ->required(),
                        Select::make('status')->label(__('classivo-library::library.fields.status'))
                            ->options(LibraryMember::statusLabels())
                            ->default('active')
                            ->required()
                            ->native(false),
                        DatePicker::make('join_date')->label(__('classivo-library::library.fields.join_date'))->default(now())->native(false),
                        DatePicker::make('expiry_date')->label(__('classivo-library::library.fields.expiry_date'))->native(false),
                    ]),
            ]);
    }
}
