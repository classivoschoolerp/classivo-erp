<?php

namespace Classivo\Hostel\Filament\Resources\Hostels;

use BackedEnum;
use Classivo\Hostel\Filament\Concerns\HostelNavigation;
use Classivo\Hostel\Filament\Resources\HostelBaseResource as Resource;
use Classivo\Hostel\Filament\Resources\Hostels\Pages\ManageHostels;
use Classivo\Hostel\Models\Hostel;
use Classivo\Hostel\Support\Hostel as HostelSupport;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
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
 * Hostels: boys / girls / combined / staff hostels with warden details and live bed counts.
 */
class HostelResource extends Resource
{
    use HostelNavigation;

    protected static string $navKey = 'hostels';

    protected static string $permissionPrefix = 'hostel.hostels';

    protected static ?string $model = Hostel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        $f = fn (string $k): string => __('classivo-hostel::hostel.fields.'.$k);

        return $schema->columns(2)->components([
            TextInput::make('name')->label($f('name'))->required()->maxLength(150),
            Select::make('type')->label($f('type'))->options(HostelSupport::options('hostel_type'))->default('boys')->required(),
            TextInput::make('intake_capacity')->label($f('intake_capacity'))->numeric()->minValue(0),
            Toggle::make('status')->label($f('active'))->default(true)->inline(false),
            TextInput::make('warden_name')->label($f('warden_name'))->maxLength(150),
            TextInput::make('warden_contact')->label($f('warden_contact'))->tel()->maxLength(60),
            Textarea::make('address')->label($f('address'))->rows(2)->columnSpanFull(),
            Textarea::make('description')->label($f('description'))->rows(2)->columnSpanFull(),
            // JPEG / PNG / WebP only: the disk is web-served, so no SVG or HTML.
            FileUpload::make('image_path')->label($f('image'))->image()
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->rules(['extensions:jpg,jpeg,png,webp'])->maxSize(4096)
                ->disk(config('classivo-hostel.disk'))->directory('hostel')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $k): string => __('classivo-hostel::hostel.fields.'.$k);

        return $table
            ->columns([
                TextColumn::make('name')->label($f('name'))->searchable()->sortable(),
                TextColumn::make('type')->label($f('type'))->badge()
                    ->formatStateUsing(fn (string $state) => HostelSupport::label('hostel_type', $state)),
                TextColumn::make('warden_name')->label($f('warden_name'))->placeholder('-'),
                TextColumn::make('total_beds')->label($f('total_beds'))->state(fn (Hostel $r) => $r->totalBeds()),
                TextColumn::make('occupied_beds')->label($f('occupied_beds'))->state(fn (Hostel $r) => $r->occupiedBeds()),
                TextColumn::make('available_beds')->label($f('available_beds'))->state(fn (Hostel $r) => $r->availableBeds()),
                IconColumn::make('status')->label($f('active'))->boolean(),
            ])
            ->filters([SelectFilter::make('type')->label($f('type'))->options(HostelSupport::options('hostel_type'))])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return ['index' => ManageHostels::route('/')];
    }
}
