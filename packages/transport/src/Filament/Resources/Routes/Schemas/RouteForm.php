<?php

namespace Classivo\Transport\Filament\Resources\Routes\Schemas;

use Classivo\Core\Support\Preset;
use Classivo\Transport\Models\Stoppage;
use Classivo\Transport\Support\L;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Route create/edit form. Route detail + a managed list of the
 * route's stoppages (route_stoppages) with per-stoppage pickup/drop time, fare and
 * boarding sequence.
 */
class RouteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(L::s('route'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')->label(L::f('title'))
                            ->placeholder(L::t('placeholders.route_title'))
                            ->required()
                            ->maxLength(120),
                        TextInput::make('code')->label(L::f('code'))->placeholder(L::t('placeholders.route_code'))->maxLength(40),
                        TextInput::make('start_point')->label(L::f('start_point'))->maxLength(120),
                        TextInput::make('end_point')->label(L::f('end_point'))->maxLength(120),
                        TextInput::make('distance_km')->label(L::f('distance_km'))->numeric()->minValue(0),
                        TextInput::make('default_fare')->label(L::f('default_fare'))->numeric()->minValue(0)->prefix(Preset::get('currency_symbol', '₹'))->default(0),
                        Textarea::make('description')->label(L::f('description'))->rows(2)->columnSpanFull(),
                        Toggle::make('status')->label(L::f('status'))->default(true),
                    ]),
                Section::make(L::s('route_stoppages'))
                    ->description(L::t('route_stoppages_help'))
                    ->schema([
                        Repeater::make('routeStoppages')->label(L::f('routeStoppages'))
                            ->relationship()
                            ->hiddenLabel()
                            ->columns(5)
                            ->defaultItems(0)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => Stoppage::find($state['stoppage_id'] ?? null)?->name)
                            ->schema([
                                Select::make('stoppage_id')->label(L::f('stoppage_id'))

                                    ->options(fn (): array => Stoppage::query()->orderBy('name')->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->required(),
                                TimePicker::make('pickup_time')->label(L::f('pickup_time'))->seconds(false),
                                TimePicker::make('drop_time')->label(L::f('drop_time'))->seconds(false),
                                TextInput::make('fare')->label(L::f('fare'))->numeric()->minValue(0)->prefix(Preset::get('currency_symbol', '₹'))->default(0),
                                TextInput::make('sequence')->label(L::f('sequence'))->numeric()->minValue(0)->default(0),
                            ]),
                    ]),
            ]);
    }
}
