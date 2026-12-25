<?php

namespace Classivo\Transport\Support;

use Classivo\Transport\Models\Driver;
use Classivo\Transport\Models\Route;
use Classivo\Transport\Models\RouteVehicle;
use Classivo\Transport\Models\StudentTransport;
use Classivo\Transport\Models\Vehicle;
use Illuminate\Support\Collection;

/**
 * TransportDrivers — the ONE answer to "who is driving this child's bus?".
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * WHY THIS CLASS EXISTS
 * ─────────────────────────────────────────────────────────────────────────────
 * A driver can be recorded in TWO places, and both are real UI:
 *
 *   • `vehicles.driver_id`      — the vehicle's primary driver (Vehicles CRUD)
 *   • `route_vehicles.driver_id` — the driver for one route↔vehicle mapping,
 *     written and displayed by the Assign Vehicle to Route page
 *
 * Until this class existed the two were read by different screens:
 * any API/mobile consumer read only the
 * vehicle's own driver, while the Assign-Vehicle-to-Route page showed only the
 * per-route one. An administrator who set a route driver therefore saw one
 * name in the panel and parents saw another (or none) — with no way to tell
 * which was in force.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * PRECEDENCE (documented, single-sourced — every serialization uses it)
 * ─────────────────────────────────────────────────────────────────────────────
 *   1. the `route_vehicles` row for exactly this (route_id, vehicle_id) when it
 *      names a driver — the administrator's own per-route choice wins, because
 *      it is the more specific statement AND the one the panel displays;
 *   2. otherwise `vehicles.driver_id`, the vehicle's primary driver;
 *   3. otherwise nobody, and the payload says so with nulls rather than a
 *      half-filled contact.
 *
 * SHIFT AMBIGUITY. `route_vehicles` carries a shift (morning/evening/both) but
 * has a soft-delete-aware UNIQUE key on (route_id, vehicle_id), so one live row
 * per pair is all the schema permits and the shift never has to break a tie in
 * a healthy database. Legacy or restored rows could still collide, so the pick
 * is deterministic rather than "whatever the database returned first":
 * ACTIVE rows before inactive, rows naming a driver before rows that do not,
 * then shift in the order both → morning → evening (the widest cover first),
 * then the lowest id. {@see self::preferenceKey()}.
 */
class TransportDrivers
{
    /** Widest cover first — a `both` mapping is in force whatever the hour. */
    private const SHIFT_ORDER = ['both' => 0, 'morning' => 1, 'evening' => 2];

    /** The driver came from the route↔vehicle mapping (precedence 1). */
    public const SOURCE_ROUTE_VEHICLE = 'route_vehicle';

    /** The driver came from the vehicle's own record (precedence 2). */
    public const SOURCE_VEHICLE = 'vehicle';

    /**
     * The driver to show for one student's transport assignment.
     *
     * Query-free when the caller has eager-loaded `vehicle.driver` and
     * `vehicle.routeVehicles.driver`; falls back to loading them lazily so a
     * single-record panel screen still gets the right answer.
     */
    public static function forAssignment(StudentTransport $assignment): ?Driver
    {
        return self::forVehicleOnRoute(
            $assignment->route_id,
            $assignment->vehicle,
            self::loadedMappings($assignment->vehicle),
        );
    }

    /**
     * The driver of $vehicle as it runs $routeId, by the precedence above.
     *
     * @param  Collection<int, RouteVehicle>|null  $mappings  already-loaded
     *                                                        route_vehicles rows for the vehicle, to keep this query-free
     */
    public static function forVehicleOnRoute(?int $routeId, ?Vehicle $vehicle, ?Collection $mappings = null): ?Driver
    {
        return self::mappingFor($routeId, $vehicle, $mappings)?->driver ?? $vehicle?->driver;
    }

    /**
     * Where the answer came from — so a payload can be honest about which of
     * the two sources the reader is looking at.
     *
     * @param  Collection<int, RouteVehicle>|null  $mappings
     */
    public static function sourceFor(?int $routeId, ?Vehicle $vehicle, ?Collection $mappings = null): ?string
    {
        if (self::mappingFor($routeId, $vehicle, $mappings) !== null) {
            return self::SOURCE_ROUTE_VEHICLE;
        }

        return $vehicle?->driver === null ? null : self::SOURCE_VEHICLE;
    }

    /**
     * The winning `route_vehicles` row for a (route, vehicle) pair — ONLY when
     * it actually names a driver, since a mapping with no driver says nothing
     * about who drives and must not shadow the vehicle's own.
     *
     * @param  Collection<int, RouteVehicle>|null  $mappings
     */
    public static function mappingFor(?int $routeId, ?Vehicle $vehicle, ?Collection $mappings = null): ?RouteVehicle
    {
        if ($routeId === null || $vehicle === null) {
            return null;
        }

        $candidates = ($mappings ?? self::loadedMappings($vehicle) ?? self::fetchMappings($vehicle))
            ->where('route_id', $routeId)
            ->whereNotNull('driver_id');

        return $candidates
            ->sortBy(fn (RouteVehicle $m): string => self::preferenceKey($m))
            ->first(fn (RouteVehicle $m): bool => $m->driver !== null);
    }

    /**
     * Every vehicle serving a route, in a deterministic order, each with the
     * driver that precedence hands it. The route-level admin views list these
     * rather than picking one of several vehicles at random.
     *
     * Order: the route's own `route_vehicles` mappings first (active before
     * inactive, then lowest vehicle id), which is what makes the "primary"
     * vehicle on a single-value payload stable instead of database-dependent.
     *
     * @param  iterable<int, Vehicle>  $fallbackVehicles  vehicles derived from the riders,
     *                                                    used only when the route has no mappings at all
     * @return list<array{vehicle: Vehicle, driver: ?Driver, shift: ?string, active: bool, source: string}>
     */
    public static function forRoute(Route $route, iterable $fallbackVehicles = []): array
    {
        $mappings = $route->relationLoaded('routeVehicles')
            ? $route->routeVehicles
            // Not preloaded (a single-route caller): pull the vehicle and both
            // candidate drivers in one go rather than one query per mapping.
            : $route->routeVehicles()->with(['vehicle.driver', 'driver'])->get();

        $rows = $mappings
            ->filter(fn (RouteVehicle $m): bool => $m->vehicle !== null)
            ->sortBy(fn (RouteVehicle $m): string => sprintf('%d-%010d-%s', $m->status ? 0 : 1, $m->vehicle_id, self::preferenceKey($m)))
            // One row per vehicle even if the unique key was ever bypassed —
            // the sort above decided which of two rows for the same vehicle
            // wins, so the list can never show a bus twice with two drivers.
            ->unique('vehicle_id')
            // Through the same primitive any other consumer uses, rather than
            // a second copy of the rule sitting inside this method.
            ->map(fn (RouteVehicle $m): array => [
                'vehicle' => $m->vehicle,
                'driver' => self::forVehicleOnRoute($m->route_id, $m->vehicle, collect([$m])),
                'shift' => $m->shift,
                'active' => (bool) $m->status,
                'source' => self::sourceFor($m->route_id, $m->vehicle, collect([$m])),
            ])
            ->values()
            ->all();

        if ($rows !== []) {
            return $rows;
        }

        // No formal mapping: plenty of installs never fill route_vehicles in
        // and attach the bus to the RIDERS instead, so those vehicles are the
        // honest answer — there is simply no per-route driver to prefer.
        return collect($fallbackVehicles)
            ->filter()
            ->unique('id')
            ->sortBy('id')
            ->map(fn (Vehicle $v): array => [
                'vehicle' => $v,
                'driver' => $v->driver,
                'shift' => null,
                'active' => (bool) $v->status,
                'source' => self::SOURCE_VEHICLE,
            ])
            ->values()
            ->all();
    }

    /**
     * Sortable preference key for two mappings of the same pair: active first,
     * then a named driver, then the widest shift, then the lowest id.
     */
    private static function preferenceKey(RouteVehicle $mapping): string
    {
        return sprintf(
            '%d-%d-%d-%010d',
            $mapping->status ? 0 : 1,
            $mapping->driver_id === null ? 1 : 0,
            self::SHIFT_ORDER[$mapping->shift] ?? count(self::SHIFT_ORDER),
            $mapping->id,
        );
    }

    /**
     * The vehicle's mappings if the caller already loaded them, else null so
     * the reader can decide whether to pay for a query.
     *
     * @return Collection<int, RouteVehicle>|null
     */
    private static function loadedMappings(?Vehicle $vehicle): ?Collection
    {
        return $vehicle?->relationLoaded('routeVehicles') ? $vehicle->routeVehicles : null;
    }

    /** @return Collection<int, RouteVehicle> */
    private static function fetchMappings(Vehicle $vehicle): Collection
    {
        // Loaded onto the model so a second reader on the same instance (the
        // panel renders driver name and phone separately) does not re-query.
        $vehicle->load('routeVehicles.driver');

        return $vehicle->routeVehicles;
    }
}
