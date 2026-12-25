<?php

namespace Classivo\Transport\Filament\Resources\Routes;

use BackedEnum;
use Classivo\Transport\Filament\Concerns\AuthorizesTransportResource;
use Classivo\Transport\Filament\Concerns\HasTransportNavigation;
use Classivo\Transport\Filament\Resources\Routes\Pages\CreateRoute;
use Classivo\Transport\Filament\Resources\Routes\Pages\EditRoute;
use Classivo\Transport\Filament\Resources\Routes\Pages\ListRoutes;
use Classivo\Transport\Filament\Resources\Routes\Schemas\RouteForm;
use Classivo\Transport\Filament\Resources\Routes\Tables\RoutesTable;
use Classivo\Transport\Models\Route;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Transport routes, with their stoppages managed on the route form.
 */
class RouteResource extends Resource
{
    use AuthorizesTransportResource, HasTransportNavigation;

    protected static string $permissionKey = 'routes';

    protected static string $navKey = 'routes';

    protected static ?string $model = Route::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return RouteForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RoutesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoutes::route('/'),
            'create' => CreateRoute::route('/create'),
            'edit' => EditRoute::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
