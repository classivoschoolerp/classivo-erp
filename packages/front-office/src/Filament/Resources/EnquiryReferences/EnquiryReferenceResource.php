<?php

namespace Classivo\FrontOffice\Filament\Resources\EnquiryReferences;

use BackedEnum;
use Classivo\FrontOffice\Filament\Concerns\FrontOfficeNavigation;
use Classivo\FrontOffice\Filament\Resources\EnquiryReferences\Pages\ManageEnquiryReferences;
use Classivo\FrontOffice\Filament\Resources\FrontOfficeResource as Resource;
use Classivo\FrontOffice\Models\EnquiryReference;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Lookup list managed in a modal: name, description, active flag.
 */
class EnquiryReferenceResource extends Resource
{
    use FrontOfficeNavigation;

    protected static string $navKey = 'enquiry_references';

    protected static string $permissionPrefix = 'front_office.enquiry_references';

    protected static ?string $model = EnquiryReference::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?int $navigationSort = 94;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('classivo-front-office::front-office.fields.name'))->required()->maxLength(150),
            Textarea::make('description')->label(__('classivo-front-office::front-office.fields.description'))->rows(2),
            Toggle::make('status')->label(__('classivo-front-office::front-office.fields.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('classivo-front-office::front-office.fields.name'))->searchable()->sortable(),
                TextColumn::make('description')->label(__('classivo-front-office::front-office.fields.description'))->limit(60)->placeholder('-'),
                IconColumn::make('status')->label(__('classivo-front-office::front-office.fields.active'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return ['index' => ManageEnquiryReferences::route('/')];
    }
}
