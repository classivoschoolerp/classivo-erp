# classivo/hostel

School hostel: hostels, room types, rooms, bed capacity and student allocation.

## What it does

Hostel keeps track of rooms and which student sleeps where.

- Add hostels with a warden name and contact.
- Add room types with a cost per bed.
- Add rooms to a hostel with floor, number of beds and an optional cost per bed.
- Allocate a student to a room. The room must have a free bed. If the room is full the allocation is refused. A new allocation ends the student's earlier active one.
- The fee is the fee you type, else the room's cost per bed, else the room type's cost.
- Vacate a student when they leave.
- See an occupancy report of total, occupied and free beds.

The package does not bill the fee. It announces events, and other code (for example fees) can listen.

## Screens

All screens are in the navigation group **Hostel**.

| Screen | What it does | Where |
|---|---|---|
| Hostels | Hostels with warden details | Hostel |
| Room Types | Types of room and cost | Hostel |
| Hostel Rooms | Rooms, floor, beds, cost | Hostel |
| Allocations | Allocate a student, Vacate action | Hostel |
| Occupancy Report | Beds total, occupied and free | Hostel |

## Permissions

Deny by default.

- `hostel.hostels.view`, `.create`, `.update`, `.delete`
- `hostel.room_types.view`, `.create`, `.update`, `.delete`
- `hostel.rooms.view`, `.create`, `.update`, `.delete`
- `hostel.allocations.view`, `.create`, `.update`, `.delete`
- `hostel.allocate`
- `hostel.vacate`
- `hostel.reports.view`

Default roles: none (`grant_to_roles` is empty). `HostelPermissionSeeder` (needs `spatie/laravel-permission`) creates the permissions and grants all to the roles you list. Without spatie, each falls back to a truthy `is_admin` attribute on the user.

## Configuration

Publish: `php artisan vendor:publish --tag=classivo-hostel-config` (translations: `classivo-hostel-lang`). File: `config/classivo-hostel.php`.

| Key | Default | Meaning |
|---|---|---|
| `student_model` | `Classivo\Students\Models\Student` | Model allocations point at |
| `disk` | `public` (env `CLASSIVO_HOSTEL_DISK`) | Disk for hostel images |
| `define_gates` | `true` | `is_admin` fallback gates when spatie is absent |
| `grant_to_roles` | `[]` | Roles the seeder grants every permission |

No console commands.

## Events

Emitted (in `Classivo\Hostel\Events`):

| Class | When | Payload |
|---|---|---|
| `HostelFeeAssigned` | A student is allocated and the fee is above zero | allocationId, studentId, hostelId, roomId, amount, fromDate, schoolId, branchId |
| `HostelAllocationVacated` | An allocation ends | allocationId, studentId, hostelId, roomId, toDate, schoolId, branchId |

Listened: none.

## Install

```
composer require classivo/hostel
php artisan migrate
```

Register the plugin:

```php
$panel->plugin(\Classivo\Hostel\HostelPlugin::make())
```

Requires `classivo/core`, `classivo/students` and `filament/filament`. Install `spatie/laravel-permission` to grant roles. Optional demo data: `HostelSeeder`.

## Known limitations

- No fee billing, meals, visitors or gate pass. Fees move only by event.
- TODO: confirm whether `classivo/fees` listens to `HostelFeeAssigned` in the monorepo.
