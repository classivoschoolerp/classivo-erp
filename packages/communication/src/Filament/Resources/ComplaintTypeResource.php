<?php

namespace Classivo\Communication\Filament\Resources;

use BackedEnum;
use Classivo\Communication\Filament\Resources\Pages\ManageComplaintTypes;
use Classivo\Communication\Models\ComplaintType;
use Classivo\Communication\Support\Lang;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ComplaintTypeResource extends CommunicationResource
{
    protected static string $permissionPrefix = 'complaint_types';

    protected static string $navKey = 'complaint_types';

    protected static ?string $model = ComplaintType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 71;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label(Lang::t('fields.name'))->required()->maxLength(255),
            Toggle::make('status')->label(Lang::t('fields.active'))->default(true)->inline(false),
            TextInput::make('description')->label(Lang::t('fields.description'))->maxLength(255)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(Lang::t('fields.name'))->searchable()->sortable()->weight('medium'),
                TextColumn::make('description')->label(Lang::t('fields.description'))->placeholder('-')->limit(50),
                TextColumn::make('complaints_count')->label(Lang::t('nav.complaints'))->counts('complaints')->badge()->color('gray'),
                IconColumn::make('status')->label(Lang::t('fields.active'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return ['index' => ManageComplaintTypes::route('/')];
    }
}
