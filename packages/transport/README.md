# classivo/transport

Routes, stoppages (pickup points), vehicles, drivers and student transport assignment for Classivo ERP, as a Laravel + Filament 4 package.

- Models: Route, Stoppage, RouteStoppage (per-route pickup/drop time, fare, sequence), Vehicle, VehicleMaintenance, Driver, RouteVehicle, StudentTransport.
- `TransportAssignmentService`: assigns a student to route + pickup point + vehicle, enforces seat capacity, retires the previous assignment, resolves the fare.
- Filament plugin `Classivo\Transport\TransportPlugin`: four resources, Assign Student Transport, Assign Vehicle to Route, Transport Reports (route-wise students, vehicles, drivers, document-expiry alerts).
- English and Hindi translations, demo seeder `Classivo\Transport\Database\Seeders\TransportDemoSeeder`.

## Transport fees (no dependency on fees)

Transport never calls the fees package. Fees can consume either:

- the event `Classivo\Transport\Events\TransportAssigned` (assignment row, monthly fare, ids of retired assignments), or
- the contract `Classivo\Transport\Contracts\ResolvesTransportFare` (`monthlyFareForStudent`, `activeAssignmentForStudent`, `fareFor`), bound to `TransportFareLookup` by default.

## Permissions

Deny by default. Every resource and page checks spatie-style permission names with `$user->can()`: `transport.<routes|stoppages|vehicles|drivers>.<view|create|update|delete|restore|force_delete>`, `transport.assign_student`, `transport.assign_vehicle`, `transport.reports.view`. `TransportPermissionSeeder` creates them and grants all to the roles in `config('transport.grant_to_roles')` (default `admin`).

## Requirements

`classivo/core` and a `Classivo\Students\Models\Student` model (the `classivo/students` package) with `full_name` and `admission_no`. If the students table has `route_id`, `pickup_point_id` or `vehicle_id` columns they are kept in step on assignment.

## Tests

`composer install && vendor/bin/phpunit` (sqlite in memory). The tests ship a tiny students table and, when `classivo/students` is absent, a stand-in Student model (tests/Support).

MIT licensed.

## Live tracking

Vendor-neutral and key-free.

- `Contracts\GpsProvider` (`latest(Vehicle): ?GpsPosition`). Built in: `DatabaseGpsProvider` (default) and `SimulatedGpsProvider` (demo, ported simulator). Set `transport.gps.provider` to `database`, `simulated` or your own class.
- Ingest: `POST /api/transport/gps` with `Authorization: Bearer <device token>` (or `X-Device-Token`), JSON `{"lat":..,"lng":..,"speed_kmph":..,"heading":..,"recorded_at":..}` or `{"positions":[...up to 50]}`. One token per vehicle (only its SHA-256 is stored; issue it from the Vehicles table, permission `transport.vehicles.update`), throttled per token and per IP.
- `Live Map` page (Leaflet + OpenStreetMap tiles, polling) with last-seen status (online / no recent signal / offline). Permission `transport.live_map.view`.
- `TransportParentPlugin` adds `Where is my bus`: only the selected child's vehicle and route stops; permission `transport.where_is_my_bus` and the child must belong to the user (`Contracts\ResolvesGuardianChildren`, default reads guardians of the students package).
- `php artisan transport:prune-positions` removes fixes older than `transport.gps.retention_days`.
