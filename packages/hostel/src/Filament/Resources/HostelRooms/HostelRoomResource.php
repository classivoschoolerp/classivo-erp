<?php

namespace Classivo\Hostel\Filament\Resources\HostelRooms;

use BackedEnum;
use Classivo\Hostel\Filament\Concerns\HostelNavigation;
use Classivo\Hostel\Filament\Resources\HostelBaseResource as Resource;
use Classivo\Hostel\Filament\Resources\HostelRooms\Pages\ManageHostelRooms;
use Classivo\Hostel\Models\Hostel;
use Classivo\Hostel\Models\HostelRoom;
use Classivo\Hostel\Models\RoomType;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Hostel rooms: numbered rooms with bed capacity and a per-bed cost.
 */
class HostelRoomResource extends Resource
{
    use HostelNavigation;

    protected static string $navKey = 'rooms';

    protected static string $permissionPrefix = 'hostel.rooms';

    protected static ?string $model = HostelRoom::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        $f = fn (string $k): string => __('classivo-hostel::hostel.fields.'.$k);

        return $schema->columns(2)->components([
            Select::make('hostel_id')->label($f('hostel_id'))->required()
                ->options(fn () => Hostel::query()->where('status', true)->orderBy('name')->pluck('name', 'id')->all()),
            Select::make('room_type_id')->label($f('room_type_id'))
                ->options(fn () => RoomType::query()->where('status', true)->orderBy('name')->pluck('name', 'id')->all()),
            TextInput::make('room_no')->label($f('room_no'))->required()->maxLength(50),
            TextInput::make('floor')->label($f('floor'))->maxLength(50),
            TextInput::make('capacity')->label($f('capacity'))->numeric()->minValue(1)->default(1)->required(),
            TextInput::make('cost_per_bed')->label($f('cost_per_bed'))->numeric()->minValue(0),
            Toggle::make('status')->label($f('active'))->default(true)->inline(false),
            Textarea::make('description')->label($f('description'))->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $k): string => __('classivo-hostel::hostel.fields.'.$k);

        return $table
            ->columns([
                TextColumn::make('hostel.name')->label($f('hostel_id'))->sortable(),
                TextColumn::make('room_no')->label($f('room_no'))->searchable()->sortable(),
                TextColumn::make('roomType.name')->label($f('room_type_id'))->placeholder('-'),
                TextColumn::make('floor')->label($f('floor'))->placeholder('-'),
                TextColumn::make('capacity')->label($f('capacity')),
                TextColumn::make('occupied')->label($f('occupied_beds'))->state(fn (HostelRoom $r) => $r->occupiedBeds()),
                TextColumn::make('cost_per_bed')->label($f('cost_per_bed'))->placeholder('-'),
                IconColumn::make('status')->label($f('active'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('hostel_id')->label($f('hostel_id'))
                    ->options(fn () => Hostel::query()->orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('room_no');
    }

    public static function getPages(): array
    {
        return ['index' => ManageHostelRooms::route('/')];
    }
}
