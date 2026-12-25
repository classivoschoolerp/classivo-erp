<?php

namespace Classivo\Transport\Filament\Resources\Drivers;

use BackedEnum;
use Classivo\Core\Support\Preset;
use Classivo\Transport\Filament\Concerns\AuthorizesTransportResource;
use Classivo\Transport\Filament\Concerns\HasTransportNavigation;
use Classivo\Transport\Filament\Resources\Drivers\Pages\CreateDriver;
use Classivo\Transport\Filament\Resources\Drivers\Pages\EditDriver;
use Classivo\Transport\Filament\Resources\Drivers\Pages\ListDrivers;
use Classivo\Transport\Models\Driver;
use Classivo\Transport\Support\L;
use Classivo\Transport\Support\TransportPermissions;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Driver master with licence and contact detail; photo and licence document are stored as files.
 */
class DriverResource extends Resource
{
    use AuthorizesTransportResource, HasTransportNavigation;

    protected static string $permissionKey = 'drivers';

    protected static string $navKey = 'drivers';

    protected static ?string $model = Driver::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(L::s('driver'))
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label(L::f('name'))->required()->maxLength(120),
                    TextInput::make('phone')->label(L::f('phone'))->tel()->maxLength(30),
                    TextInput::make('alternate_phone')->label(L::f('alternate_phone'))->tel()->maxLength(30),
                    TextInput::make('license_number')->label(L::f('license_number'))->maxLength(60),
                    DatePicker::make('license_expiry')->label(L::f('license_expiry')),
                    TextInput::make('blood_group')->label(L::f('blood_group'))->maxLength(10),
                    TextInput::make('emergency_contact')->label(L::f('emergency_contact'))->maxLength(60),
                    TextInput::make('salary')->label(L::f('salary'))->numeric()->minValue(0)->prefix(Preset::get('currency_symbol', '₹')),
                    DatePicker::make('joining_date')->label(L::f('joining_date')),
                    Toggle::make('status')->label(L::f('status'))->default(true),
                    Textarea::make('address')->label(L::f('address'))->rows(2)->columnSpanFull(),
                ]),
            Section::make(L::s('documents'))
                ->columns(2)
                ->schema([
                    FileUpload::make('photo_path')->label(L::f('photo_path'))->disk(config('transport.disk'))->directory('transport/drivers')->image()->avatar()->maxSize(2048),
                    FileUpload::make('license_document_path')->label(L::f('license_document_path'))->disk(config('transport.private_disk'))->directory('transport/licences')->maxSize(5120),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(L::f('name'))->searchable()->sortable(),
                TextColumn::make('phone')->label(L::f('phone'))->placeholder('—')->searchable(),
                TextColumn::make('license_number')->label(L::f('license_number'))->placeholder('—')->searchable(),
                TextColumn::make('license_expiry')->label(L::f('license_expiry'))->date()->placeholder('—')->sortable(),
                TextColumn::make('vehicles_count')->label(L::f('vehicles_count'))->counts('vehicles')->badge()->color('info'),
                ToggleColumn::make('status')->label(L::f('status'))->disabled(fn (): bool => ! TransportPermissions::allows(TransportPermissions::for('drivers', 'update'))),
            ])
            ->filters([
                TernaryFilter::make('status')->label(L::f('status')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()->authorize(fn (): bool => TransportPermissions::allows(TransportPermissions::for('drivers', 'update'))),
                DeleteAction::make()->authorize(fn (): bool => TransportPermissions::allows(TransportPermissions::for('drivers', 'delete'))),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDrivers::route('/'),
            'create' => CreateDriver::route('/create'),
            'edit' => EditDriver::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
