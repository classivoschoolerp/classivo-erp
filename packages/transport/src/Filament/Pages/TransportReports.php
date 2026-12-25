<?php

namespace Classivo\Transport\Filament\Pages;

use BackedEnum;
use Classivo\Transport\Filament\Concerns\HasTransportNavigation;
use Classivo\Transport\Models\Driver;
use Classivo\Transport\Models\Route;
use Classivo\Transport\Models\StudentTransport;
use Classivo\Transport\Models\Vehicle;
use Classivo\Transport\Support\TransportPermissions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Transport reports. Four blocks driven by public query methods (shared by the
 * view and tests): route-wise student list, vehicle-wise list, driver list and
 * the vehicle document-expiry alert (insurance / pollution / fitness).
 */
class TransportReports extends Page
{
    use HasTransportNavigation;

    protected static string $navKey = 'reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 7;

    protected string $view = 'transport::pages.transport-reports';

    public static function canAccess(): bool
    {
        return TransportPermissions::allows(TransportPermissions::REPORTS);
    }

    public function getTitle(): string
    {
        return __('transport::transport.nav.reports');
    }

    /**
     * Route-wise student list: one entry per route with its active riders.
     *
     * @return Collection<int, object>
     */
    public function routeWiseStudents(): Collection
    {
        return Route::query()
            ->with(['studentTransports' => fn ($q) => $q->where('status', 'active')->with(['student', 'stoppage'])])
            ->orderBy('title')
            ->get()
            ->map(fn (Route $route): object => (object) [
                'route' => $route->title,
                'students' => $route->studentTransports->map(fn (StudentTransport $t): object => (object) [
                    'name' => $t->student?->full_name ?? '—',
                    'admission_no' => $t->student?->admission_no ?? '—',
                    'stoppage' => $t->stoppage?->name ?? '—',
                    'fare' => (float) $t->fare,
                ]),
                'count' => $route->studentTransports->count(),
            ]);
    }

    /**
     * Vehicle-wise list: vehicles with rider count, routes and driver.
     *
     * @return Collection<int, object>
     */
    public function vehicleList(): Collection
    {
        return Vehicle::query()
            ->with(['driver', 'routes'])
            ->withCount(['studentTransports as riders_count' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('vehicle_number')
            ->get()
            ->map(fn (Vehicle $v): object => (object) [
                'vehicle_number' => $v->vehicle_number,
                'type' => __('transport::transport.types.'.$v->type),
                'capacity' => (int) $v->capacity,
                'driver' => $v->driver?->name ?? '—',
                'routes' => $v->routes->pluck('title')->implode(', ') ?: '—',
                'riders' => (int) $v->riders_count,
            ]);
    }

    /**
     * @return Collection<int, object>
     */
    public function driverList(): Collection
    {
        return Driver::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Driver $d): object => (object) [
                'name' => $d->name,
                'phone' => $d->phone ?? '—',
                'license' => $d->license_number ?? '—',
                'license_expiry' => $d->license_expiry?->format('d M Y') ?? '—',
            ]);
    }

    /**
     * Vehicles whose insurance / pollution / fitness date falls within $days
     * days (default 30) or is already past.
     *
     * @return Collection<int, object>
     */
    public function documentExpiryAlerts(?int $days = null): Collection
    {
        $days ??= (int) config('transport.expiry_alert_days', 30);

        return Vehicle::query()
            ->documentsExpiringWithin($days)
            ->orderBy('vehicle_number')
            ->get()
            ->map(function (Vehicle $v) use ($days): object {
                $next = $v->nextExpiringDocument($days);

                return (object) [
                    'vehicle_number' => $v->vehicle_number,
                    'document' => $next['label'] ?? '—',
                    'expires_on' => $next['date']?->format('d M Y') ?? '—',
                    'days_left' => $next ? (int) now()->startOfDay()->diffInDays($next['date'], false) : null,
                ];
            });
    }
}
