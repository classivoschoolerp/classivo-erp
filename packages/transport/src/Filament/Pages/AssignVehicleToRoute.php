<?php

namespace Classivo\Transport\Filament\Pages;

use BackedEnum;
use Classivo\Transport\Filament\Concerns\HasTransportNavigation;
use Classivo\Transport\Models\Driver;
use Classivo\Transport\Models\Route;
use Classivo\Transport\Models\RouteVehicle;
use Classivo\Transport\Models\Vehicle;
use Classivo\Transport\Support\L;
use Classivo\Transport\Support\TransportPermissions;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section as FormSection;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Assign Vehicle to Route. Map one or more vehicles (with a driver and shift) to a
 * route, writing route_vehicles rows. A table shows the current mappings.
 *
 * @property-read Schema $form
 */
class AssignVehicleToRoute extends Page implements HasForms
{
    use HasTransportNavigation, InteractsWithForms;

    protected static string $navKey = 'assign_vehicle';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static ?int $navigationSort = 6;

    protected string $view = 'transport::pages.assign-vehicle-to-route';

    public static function canAccess(): bool
    {
        return TransportPermissions::allows(TransportPermissions::ASSIGN_VEHICLE);
    }

    public function getTitle(): string
    {
        return __('transport::transport.nav.assign_vehicle');
    }

    /** @var array<string, mixed> | null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(['shift' => 'both']);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FormSection::make(L::t('sections.map_vehicles'))
                    ->columns(2)
                    ->schema([
                        Select::make('route_id')->label(L::f('route_id'))

                            ->options(fn (): array => Route::query()->orderBy('title')->pluck('title', 'id')->all())
                            ->searchable()
                            ->required(),
                        Select::make('vehicle_ids')->label(L::f('vehicle_ids'))

                            ->multiple()
                            ->options(fn (): array => Vehicle::query()->orderBy('vehicle_number')->pluck('vehicle_number', 'id')->all())
                            ->searchable()
                            ->required(),
                        Select::make('driver_id')->label(L::f('driver_id'))

                            ->options(fn (): array => Driver::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable(),
                        Select::make('shift')->label(L::f('shift'))->options(L::options('shifts', RouteVehicle::SHIFTS))->default('both')->required(),
                        Actions::make([
                            Action::make('assign')->label(L::t('actions.assign_vehicle'))

                                ->icon(Heroicon::OutlinedLink)
                                ->color('primary')
                                ->action(fn () => $this->assign()),
                        ])->columnSpanFull(),
                    ]),
            ])
            ->statePath('data');
    }

    public function assign(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();
        $route = Route::find($data['route_id'] ?? null);
        $vehicleIds = $data['vehicle_ids'] ?? [];

        if (! $route || empty($vehicleIds)) {
            Notification::make()->warning()->title(__('transport::transport.notify.choose_route_vehicle'))->send();

            return;
        }

        foreach ($vehicleIds as $vehicleId) {
            RouteVehicle::updateOrCreate(
                ['route_id' => $route->id, 'vehicle_id' => $vehicleId],
                ['driver_id' => $data['driver_id'] ?? null, 'shift' => $data['shift'] ?? 'both', 'status' => true],
            );
        }

        Notification::make()->success()->title(__('transport::transport.notify.vehicles_assigned', ['count' => count($vehicleIds), 'route' => $route->title]))->send();
    }

    /** Current route → vehicle mappings for the on-page table. */
    public function mappings(): Collection
    {
        return RouteVehicle::query()
            // vehicle.driver as well: a mapping with no driver of its own
            // reports the vehicle's, and the table says so.
            ->with(['route', 'vehicle.driver', 'driver'])
            ->latest('id')
            ->limit(50)
            ->get();
    }
}
