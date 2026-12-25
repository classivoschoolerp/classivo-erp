<?php

namespace Classivo\Transport\Filament\Resources\Vehicles;

use BackedEnum;
use Classivo\Core\Support\Preset;
use Classivo\Transport\Filament\Concerns\AuthorizesTransportResource;
use Classivo\Transport\Filament\Concerns\HasTransportNavigation;
use Classivo\Transport\Filament\Resources\Vehicles\Pages\CreateVehicle;
use Classivo\Transport\Filament\Resources\Vehicles\Pages\EditVehicle;
use Classivo\Transport\Filament\Resources\Vehicles\Pages\ListVehicles;
use Classivo\Transport\Models\Driver;
use Classivo\Transport\Models\Vehicle;
use Classivo\Transport\Models\VehicleMaintenance;
use Classivo\Transport\Support\L;
use Classivo\Transport\Support\TransportPermissions;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Vehicle master with capacity, primary driver, document-expiry dates (highlighted red when due within 30 days) and an optional service/fuel log.
 */
class VehicleResource extends Resource
{
    use AuthorizesTransportResource, HasTransportNavigation;

    protected static string $permissionKey = 'vehicles';

    protected static string $navKey = 'vehicles';

    protected static ?string $model = Vehicle::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'vehicle_number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(L::s('vehicle'))
                ->columns(3)
                ->schema([
                    TextInput::make('vehicle_number')->label(L::f('vehicle_number'))->required()->maxLength(40),
                    TextInput::make('model')->label(L::f('model'))->maxLength(80),
                    TextInput::make('made_year')->label(L::f('made_year'))->numeric()->minValue(1950)->maxValue((int) date('Y') + 1),
                    Select::make('type')->label(L::f('type'))->options(L::options('types', Vehicle::TYPES))->default('bus')->required(),
                    TextInput::make('capacity')->label(L::f('capacity'))->numeric()->minValue(0)->default(0),
                    Select::make('driver_id')->label(L::f('driver_id'))

                        ->options(fn (): array => Driver::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->preload(),
                    TextInput::make('registration_number')->label(L::f('registration_number'))->maxLength(60),
                    TextInput::make('chassis_no')->label(L::f('chassis_no'))->maxLength(60),
                    TextInput::make('engine_no')->label(L::f('engine_no'))->maxLength(60),
                    TextInput::make('gps_device_id')->label(L::f('gps_device_id'))->maxLength(60),
                    Toggle::make('status')->label(L::f('status'))->default(true),
                ]),
            Section::make(L::s('documents'))
                ->columns(3)
                ->schema([
                    TextInput::make('insurance_number')->label(L::f('insurance_number'))->maxLength(60),
                    DatePicker::make('insurance_expiry')->label(L::f('insurance_expiry')),
                    DatePicker::make('pollution_expiry')->label(L::f('pollution_expiry')),
                    DatePicker::make('fitness_expiry')->label(L::f('fitness_expiry')),
                    TextInput::make('permit_details')->label(L::f('permit_details'))->maxLength(120),
                    FileUpload::make('photo_path')->label(L::f('photo_path'))->disk(config('transport.disk'))->directory('transport/vehicles')->image()->maxSize(2048),
                    Textarea::make('note')->label(L::f('note'))->rows(2)->columnSpanFull(),
                ]),
            Section::make(L::s('maintenance'))
                ->collapsed()
                ->schema([
                    Repeater::make('maintenances')->label(L::f('maintenances'))
                        ->relationship()
                        ->hiddenLabel()
                        ->columns(4)
                        ->defaultItems(0)
                        ->collapsible()
                        ->schema([
                            DatePicker::make('date')->label(L::f('date'))->required(),
                            Select::make('type')->label(L::f('type'))->options(L::options('maintenance_types', VehicleMaintenance::TYPES))->default('service')->required(),
                            TextInput::make('odometer')->label(L::f('odometer'))->numeric()->minValue(0),
                            TextInput::make('cost')->label(L::f('cost'))->numeric()->minValue(0)->prefix(Preset::get('currency_symbol', '₹'))->default(0),
                            TextInput::make('litres')->label(L::f('litres'))->numeric()->minValue(0),
                            TextInput::make('vendor')->label(L::f('vendor'))->maxLength(120),
                            DatePicker::make('next_service_due')->label(L::f('next_service_due')),
                            TextInput::make('note')->label(L::f('note'))->maxLength(255),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('vehicle_number')->label(L::f('vehicle_number'))->searchable()->sortable(),
                TextColumn::make('model')->label(L::f('model'))->placeholder('—')->toggleable(),
                TextColumn::make('type')->label(L::f('type'))->badge()->formatStateUsing(fn (?string $state): string => __('transport::transport.types.'.$state)),
                TextColumn::make('capacity')->label(L::f('capacity'))->sortable(),
                TextColumn::make('driver.name')->label(L::f('driver.name'))->placeholder('—'),
                TextColumn::make('insurance_expiry')->label(L::f('insurance_expiry'))

                    ->date()
                    ->placeholder('—')
                    ->color(fn ($state): string => $state && $state->lte(now()->addDays((int) config('transport.expiry_alert_days', 30))) ? 'danger' : 'gray'),
                TextColumn::make('fitness_expiry')->label(L::f('fitness_expiry'))

                    ->date()
                    ->placeholder('—')
                    ->color(fn ($state): string => $state && $state->lte(now()->addDays((int) config('transport.expiry_alert_days', 30))) ? 'danger' : 'gray'),
                ToggleColumn::make('status')->label(L::f('status'))->disabled(fn (): bool => ! TransportPermissions::allows(TransportPermissions::for('vehicles', 'update'))),
            ])
            ->filters([
                TernaryFilter::make('status')->label(L::f('status')),
                Filter::make('docs_expiring')->label(L::f('docs_expiring'))

                    ->query(fn (Builder $query): Builder => $query->documentsExpiringWithin()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('gps_token')
                    ->label(L::t('gps.issue_token'))
                    ->icon(Heroicon::OutlinedKey)
                    ->requiresConfirmation()
                    ->modalDescription(L::t('gps.issue_token_help'))
                    ->authorize(fn (): bool => TransportPermissions::allows(TransportPermissions::for('vehicles', 'update')))
                    ->action(function (Vehicle $record): void {
                        $token = $record->issueGpsToken();

                        Notification::make()->success()->persistent()
                            ->title(L::t('gps.token_issued'))
                            ->body(L::t('gps.token_body', ['token' => $token, 'url' => url(config('transport.gps.route_prefix').'/gps')]))
                            ->send();
                    }),
                EditAction::make()->authorize(fn (): bool => TransportPermissions::allows(TransportPermissions::for('vehicles', 'update'))),
                DeleteAction::make()->authorize(fn (): bool => TransportPermissions::allows(TransportPermissions::for('vehicles', 'delete'))),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('vehicle_number');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVehicles::route('/'),
            'create' => CreateVehicle::route('/create'),
            'edit' => EditVehicle::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
