<?php

namespace Classivo\Hostel\Filament\Resources\RoomTypes;

use BackedEnum;
use Classivo\Hostel\Filament\Concerns\HostelNavigation;
use Classivo\Hostel\Filament\Resources\HostelBaseResource as Resource;
use Classivo\Hostel\Filament\Resources\RoomTypes\Pages\ManageRoomTypes;
use Classivo\Hostel\Models\RoomType;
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
 * Room types (AC, Non-AC, Single, Dormitory) with a base cost per bed.
 */
class RoomTypeResource extends Resource
{
    use HostelNavigation;

    protected static string $navKey = 'room_types';

    protected static string $permissionPrefix = 'hostel.room_types';

    protected static ?string $model = RoomType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        $f = fn (string $k): string => __('classivo-hostel::hostel.fields.'.$k);

        return $schema->components([
            TextInput::make('name')->label($f('name'))->required()->maxLength(150),
            TextInput::make('cost')->label($f('cost'))->numeric()->minValue(0)->default(0)->required(),
            Textarea::make('description')->label($f('description'))->rows(2),
            Toggle::make('status')->label($f('active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $k): string => __('classivo-hostel::hostel.fields.'.$k);

        return $table
            ->columns([
                TextColumn::make('name')->label($f('name'))->searchable()->sortable(),
                TextColumn::make('cost')->label($f('cost'))->money(config('classivo.currency', 'INR'))->sortable(),
                TextColumn::make('rooms_count')->label($f('rooms'))->counts('rooms'),
                IconColumn::make('status')->label($f('active'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return ['index' => ManageRoomTypes::route('/')];
    }
}
