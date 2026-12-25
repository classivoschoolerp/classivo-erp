<?php

namespace Classivo\Transport\Filament\Resources\Stoppages;

use BackedEnum;
use Classivo\Transport\Filament\Concerns\AuthorizesTransportResource;
use Classivo\Transport\Filament\Concerns\HasTransportNavigation;
use Classivo\Transport\Filament\Resources\Stoppages\Pages\CreateStoppage;
use Classivo\Transport\Filament\Resources\Stoppages\Pages\EditStoppage;
use Classivo\Transport\Filament\Resources\Stoppages\Pages\ListStoppages;
use Classivo\Transport\Models\Stoppage;
use Classivo\Transport\Support\L;
use Classivo\Transport\Support\TransportPermissions;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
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
 * The boarding-point master; per-route pickup time and fare live on the Route form.
 */
class StoppageResource extends Resource
{
    use AuthorizesTransportResource, HasTransportNavigation;

    protected static string $permissionKey = 'stoppages';

    protected static string $navKey = 'pickup_points';

    protected static ?string $model = Stoppage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(L::s('stoppage'))
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label(L::f('name'))->required()->maxLength(120),
                    TextInput::make('distance_from_school')->label(L::f('distance_from_school'))->numeric()->minValue(0),
                    TextInput::make('latitude')->label(L::f('latitude'))->numeric(),
                    TextInput::make('longitude')->label(L::f('longitude'))->numeric(),
                    Toggle::make('status')->label(L::f('status'))->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(L::f('name'))->searchable()->sortable(),
                TextColumn::make('distance_from_school')->label(L::f('distance_from_school'))->placeholder('—')->sortable(),
                TextColumn::make('routes_count')->label(L::f('routes_count'))->counts('routes')->badge()->color('info'),
                TextColumn::make('student_transports_count')->label(L::f('student_transports_count'))->counts('studentTransports')->badge()->color('success'),
                ToggleColumn::make('status')->label(L::f('status'))->disabled(fn (): bool => ! TransportPermissions::allows(TransportPermissions::for('stoppages', 'update'))),
            ])
            ->filters([
                TernaryFilter::make('status')->label(L::f('status')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()->authorize(fn (): bool => TransportPermissions::allows(TransportPermissions::for('stoppages', 'update'))),
                DeleteAction::make()->authorize(fn (): bool => TransportPermissions::allows(TransportPermissions::for('stoppages', 'delete'))),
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
            'index' => ListStoppages::route('/'),
            'create' => CreateStoppage::route('/create'),
            'edit' => EditStoppage::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
