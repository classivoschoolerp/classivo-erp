<?php

namespace Classivo\Library\Filament\Resources\BookFines\Schemas;

use Classivo\Library\Support\Library;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fine rule form (spec §16 Settings) — the per-day overdue rate plus issue duration,
 * grace days, per-member book limit and renewal limit for the branch.
 */
class BookFineForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('classivo-library::library.sections.fine_rule'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label(__('classivo-library::library.fields.name'))->required()->maxLength(255)->default(__('classivo-library::library.defaults.fine_rule_name'))->columnSpanFull(),
                        TextInput::make('fine_per_day')->label(__('classivo-library::library.fields.fine_per_day'))
                            ->numeric()
                            ->minValue(0)
                            ->prefix(Library::currencySymbol())
                            ->default(1)
                            ->required(),
                        TextInput::make('issue_duration_days')->label(__('classivo-library::library.fields.issue_duration_days'))
                            ->numeric()
                            ->minValue(1)
                            ->default(14)
                            ->required(),
                        TextInput::make('grace_days')->label(__('classivo-library::library.fields.grace_days'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        TextInput::make('max_books')->label(__('classivo-library::library.fields.max_books'))
                            ->numeric()
                            ->minValue(1)
                            ->default(3)
                            ->required(),
                        TextInput::make('renewal_limit')->label(__('classivo-library::library.fields.renewal_limit'))
                            ->numeric()
                            ->minValue(0)
                            ->default(2)
                            ->required(),
                        Toggle::make('status')->label(__('classivo-library::library.fields.active'))->default(true)->inline(false),
                    ]),
            ]);
    }
}
