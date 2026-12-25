# classivo/transport

School transport: routes, pickup points, vehicles, drivers and student assignment with a monthly fare.

## What it does

Transport helps the school run its buses.

- Add routes and pickup points (called stoppages). A stoppage can be on many routes. Each route stoppage has a fare.
- Add vehicles (bus, van, car) with seats. Insurance, pollution and fitness dates are tracked. Documents that expire soon are flagged.
- Keep a service, repair and fuel log for each vehicle.
- Add drivers with licence documents. Licence files are kept on a private disk.
- Map vehicles to routes.
- Assign a student to a route and a pickup point. The fare is filled in from the stoppage (you can change it). If the vehicle is full, the assignment is refused. A vehicle with capacity 0 counts as unlimited. A new assignment retires the student's old active one.
- See transport reports.

Transport never calls the fees package. It announces an assignment with an event and offers a fare lookup, so fees can bill the monthly fare.

## Screens

All screens are in the navigation group **Transport**.

| Screen | What it does | Where |
|---|---|---|
| Routes | Routes and the stoppages on each, with fares | Transport |
| Pickup Points | Stoppages | Transport |
| Vehicles | Vehicles, documents, maintenance and fuel log | Transport |
| Drivers | Drivers and licences | Transport |
| Assign Student Transport | Give a student a route, pickup point and fare | Transport |
| Assign Vehicle to Route | Map one or more vehicles to a route | Transport |
| Transport Reports | Reports | Transport |

## Permissions

Deny by default. Names follow `transport.<resource>.<ability>`.

- For each of `routes`, `stoppages`, `vehicles`, `drivers`: `view`, `create`, `update`, `delete`, `restore`, `force_delete`. Example: `transport.routes.view`, `transport.drivers.force_delete`.
- `transport.assign_student`
- `transport.assign_vehicle`
- `transport.reports.view`

Default roles: config `grant_to_roles` is `['admin']`. `TransportPermissionSeeder` creates the permissions and grants all of them to roles in that list.

## Configuration

Publish: `php artisan vendor:publish --tag=transport-config` (translations: `transport-lang`). File: `config/transport.php`.

| Key | Default | Meaning |
|---|---|---|
| `disk` | `public` (env `CLASSIVO_TRANSPORT_DISK`) | Disk for driver and vehicle photos |
| `private_disk` | `local` (env `CLASSIVO_TRANSPORT_PRIVATE_DISK`) | Disk for licence documents |
| `expiry_alert_days` | `30` | Flag vehicle documents expiring within this many days |
| `grant_to_roles` | `['admin']` | Roles the seeder grants every transport permission |

No console commands.

## Events

Emitted:

| Class | When | Payload |
|---|---|---|
| `Classivo\Transport\Events\TransportAssigned` | A student is assigned transport | `assignment` (the `StudentTransport` row), `retiredAssignmentIds`; helpers `studentId()`, `monthlyFare()` |

Listened: none.

Fare contract: bind or use `Classivo\Transport\Contracts\ResolvesTransportFare` with `monthlyFareForStudent`, `activeAssignmentForStudent` and `fareFor`. The default implementation is `TransportFareLookup`.

## Install

```
composer require classivo/transport
php artisan migrate
```

Register the plugin:

```php
$panel->plugin(\Classivo\Transport\TransportPlugin::make())
```

Requires `classivo/core` and `filament/filament`. Install `classivo/students` to assign students and `spatie/laravel-permission` to grant roles. Optional demo data: `TransportDemoSeeder`.

## Known limitations

- No live tracking, no GPS and no parent app in this package.
- Fees are not billed by this package. Wire a listener on `TransportAssigned` or use the fare lookup.
- TODO: confirm how `classivo/fees` consumes the transport fare in the monorepo.
