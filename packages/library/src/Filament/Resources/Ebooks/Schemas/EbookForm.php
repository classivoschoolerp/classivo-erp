<?php

namespace Classivo\Library\Filament\Resources\Ebooks\Schemas;

use Classivo\Library\Models\BookCategory;
use Classivo\Library\Models\Ebook;
use Classivo\Library\Support\Library;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * eBook form (spec §16 "eBooks / Digital Library"): title, category, author,
 * description, cover, file (PDF/EPUB) or external URL, downloadable, status.
 */
class EbookForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('classivo-library::library.sections.ebook'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')->label(__('classivo-library::library.fields.title'))->required()->maxLength(255)->columnSpanFull(),
                        Select::make('book_category_id')->label(__('classivo-library::library.fields.book_category_id'))
                            ->options(fn (): array => BookCategory::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->preload(),
                        TextInput::make('author')->label(__('classivo-library::library.fields.author'))->maxLength(255),
                        Select::make('format')->label(__('classivo-library::library.fields.format'))
                            ->options(Ebook::formatLabels())
                            ->default('pdf')
                            ->live()
                            ->native(false),
                        Toggle::make('downloadable')->label(__('classivo-library::library.fields.downloadable'))->default(true)->inline(false),
                        Toggle::make('status')->label(__('classivo-library::library.fields.active'))->default(true)->inline(false),
                        Textarea::make('description')->label(__('classivo-library::library.fields.description'))->rows(3)->columnSpanFull(),
                    ]),
                Section::make(__('classivo-library::library.sections.source'))
                    ->columns(1)
                    ->schema([
                        TextInput::make('external_url')->label(__('classivo-library::library.fields.external_url'))
                            ->url()
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => $get('format') === 'url'),
                        FileUpload::make('file_path')->label(__('classivo-library::library.fields.file_path'))
                            ->disk(Library::disk())
                            ->directory('library/ebooks')
                            ->maxSize(51200)
                            ->acceptedFileTypes(['application/pdf', 'application/epub+zip'])
                            ->visible(fn (Get $get): bool => $get('format') !== 'url'),
                        FileUpload::make('cover_path')->label(__('classivo-library::library.fields.cover_path'))
                            ->disk(Library::disk())
                            ->directory('library/covers')
                            ->image()
                            ->maxSize(2048)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']),
                    ]),
            ]);
    }
}
