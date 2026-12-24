<?php

namespace Classivo\Library\Filament\Resources\Books\Schemas;

use Classivo\Library\Models\BookCategory;
use Classivo\Library\Support\Library;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Book form (spec §16 "Book List" form table) — title, accession no, ISBN, category,
 * author/publisher, edition/year, rack, quantity/price, purchase details, cover image
 * and description.
 */
class BookForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('classivo-library::library.sections.book'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')->label(__('classivo-library::library.fields.title'))->required()->maxLength(255)->columnSpanFull(),
                        TextInput::make('book_no')->label(__('classivo-library::library.fields.book_no'))
                            ->required()
                            ->maxLength(255)
                            ->helperText(__('classivo-library::library.help.book_no')),
                        TextInput::make('isbn')->label(__('classivo-library::library.fields.isbn'))->maxLength(255),
                        Select::make('book_category_id')->label(__('classivo-library::library.fields.book_category_id'))
                            ->options(fn (): array => BookCategory::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                TextInput::make('name')->label(__('classivo-library::library.fields.name'))->required()->maxLength(255),
                            ])
                            ->createOptionUsing(fn (array $data): int => BookCategory::create($data + ['status' => true])->id),
                        TextInput::make('author')->label(__('classivo-library::library.fields.author'))->maxLength(255),
                        TextInput::make('publisher')->label(__('classivo-library::library.fields.publisher'))->maxLength(255),
                        TextInput::make('edition')->label(__('classivo-library::library.fields.edition'))->maxLength(255),
                        TextInput::make('publish_year')->label(__('classivo-library::library.fields.publish_year'))->maxLength(255),
                        TextInput::make('language')->label(__('classivo-library::library.fields.language'))->maxLength(255),
                        TextInput::make('pages')->label(__('classivo-library::library.fields.pages'))->numeric()->minValue(1),
                        TextInput::make('rack_no')->label(__('classivo-library::library.fields.rack_no'))->maxLength(255),
                        TextInput::make('barcode')->label(__('classivo-library::library.fields.barcode'))->maxLength(255)->helperText(__('classivo-library::library.help.barcode')),
                    ]),
                Section::make(__('classivo-library::library.sections.stock'))
                    ->columns(3)
                    ->schema([
                        TextInput::make('quantity')->label(__('classivo-library::library.fields.quantity'))
                            ->numeric()
                            ->minValue(1)
                            ->default(1)
                            ->required()
                            ->helperText(__('classivo-library::library.help.quantity')),
                        TextInput::make('available_qty')->label(__('classivo-library::library.fields.available_qty'))
                            ->numeric()
                            ->minValue(0)
                            ->helperText(__('classivo-library::library.help.available_qty')),
                        TextInput::make('price')->label(__('classivo-library::library.fields.price'))->numeric()->minValue(0)->prefix(Library::currencySymbol()),
                        DatePicker::make('purchase_date')->label(__('classivo-library::library.fields.purchase_date'))->native(false),
                        TextInput::make('vendor')->label(__('classivo-library::library.fields.vendor'))->maxLength(255),
                        Toggle::make('status')->label(__('classivo-library::library.fields.active'))->default(true)->inline(false),
                    ]),
                Section::make(__('classivo-library::library.sections.cover'))
                    ->columns(1)
                    ->schema([
                        FileUpload::make('cover_path')->label(__('classivo-library::library.fields.cover_path'))
                            ->disk(Library::disk())
                            ->directory('library/covers')
                            ->image()
                            ->imageEditor()
                            ->maxSize(2048)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']),
                        Textarea::make('description')->label(__('classivo-library::library.fields.description'))->rows(3),
                    ]),
            ]);
    }
}
