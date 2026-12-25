<?php

namespace Classivo\Transport\Filament\Resources\Routes\Tables;

use Classivo\Core\Support\Preset;
use Classivo\Transport\Support\L;
use Classivo\Transport\Support\TransportPermissions;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

/**
 * Routes list: title, code, start/end, distance, stoppages/vehicles/students
 * counts, default fare, status.
 */
class RoutesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(L::f('title'))->searchable()->sortable(),
                TextColumn::make('code')->label(L::f('code'))->badge()->color('gray')->placeholder('—')->searchable(),
                TextColumn::make('start_point')->label(L::f('start_point'))->placeholder('—')->toggleable(),
                TextColumn::make('end_point')->label(L::f('end_point'))->placeholder('—')->toggleable(),
                TextColumn::make('distance_km')->label(L::f('distance_km'))->placeholder('—')->sortable(),
                TextColumn::make('route_stoppages_count')->label(L::f('route_stoppages_count'))->counts('routeStoppages')->badge()->color('info'),
                TextColumn::make('route_vehicles_count')->label(L::f('route_vehicles_count'))->counts('routeVehicles')->badge()->color('warning'),
                TextColumn::make('student_transports_count')->label(L::f('student_transports_count'))->counts('studentTransports')->badge()->color('success'),
                TextColumn::make('default_fare')->label(L::f('default_fare'))->money(Preset::get('currency', 'INR'))->sortable(),
                ToggleColumn::make('status')->label(L::f('status'))->disabled(fn (): bool => ! TransportPermissions::allows(TransportPermissions::for('routes', 'update'))),
            ])
            ->filters([
                TernaryFilter::make('status')->label(L::f('status')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()->authorize(fn (): bool => TransportPermissions::allows(TransportPermissions::for('routes', 'update'))),
                DeleteAction::make()->authorize(fn (): bool => TransportPermissions::allows(TransportPermissions::for('routes', 'delete'))),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('title');
    }
}
