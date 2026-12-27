# classivo/hostel

Hostel module for Classivo ERP (Laravel 12, Filament 4): hostels, room types, rooms and student bed
allocation with a capacity check.

- Allocation goes through `HostelAllocationService` (room row locked, one active bed per student, fee
  resolved from explicit fee, room cost, then room type cost)
- No fees code here: `HostelFeeAssigned` and `HostelAllocationVacated` events let a fees/accounting module
  raise or stop the hostel charge
- Permissions are deny-by-default (`hostel.*`, spatie/laravel-permission compatible)
- English and Hindi labels (`lang/en`, `lang/hi`)

See `INTEGRATION.md` for setup. MIT licensed.
