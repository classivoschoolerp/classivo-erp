<?php

namespace Classivo\Library\Filament\Resources\BookCategories\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Book category form (spec §16): Name, Description, Status.
 */
class BookCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('classivo-library::library.sections.category'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label(__('classivo-library::library.fields.name'))->required()->maxLength(255),
                        Toggle::make('status')->label(__('classivo-library::library.fields.active'))->default(true)->inline(false),
                        Textarea::make('description')->label(__('classivo-library::library.fields.description'))->rows(2)->columnSpanFull(),
                    ]),
            ]);
    }
}
