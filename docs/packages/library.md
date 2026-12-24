# classivo/library

School library: book catalogue, members, issue and return, holds, fines and eBooks.

## What it does

Library keeps track of books and who has them.

- Add books with category, copies, rack number, cover and price. You can import books from a CSV file.
- Give a library card to a student or a staff member.
- Issue a book, take it back, renew it, or mark it lost. The rules (days, fine per day, grace days, max books, renewals) come from a fine rule for the branch.
- A member can hold a book. If no copy is free, the member joins a queue. A held copy waits on the hold shelf for a few days.
- Late fines are worked out when a book comes back. Fines are only recorded on the issue. They are not billed.
- Add eBooks (a file or an outside link).
- See library reports.

## Screens

All screens are in the navigation group **Library**.

| Screen | What it does | Where |
|---|---|---|
| Books | Catalogue; add, edit, import CSV, issue from the table | Library |
| Book Categories | Group books | Library |
| Fine Rules | Lending and fine rules per branch | Library |
| eBooks | Digital books | Library |
| Library Members | Library cards for students and staff | Library |
| Issue / Return Book | Issue, return, renew and mark lost | Library |
| Library Reports | Reports | Library |

## Permissions

Deny by default.

- Books: `library.books.view`, `library.books.create`, `library.books.update`, `library.books.delete`, `library.books.import`
- Categories: `library.categories.view`, `.create`, `.update`, `.delete`
- Members: `library.members.view`, `.create`, `.update`, `.delete`
- Fine rules: `library.fine_rules.view`, `.create`, `.update`, `.delete`
- eBooks: `library.ebooks.view`, `.create`, `.update`, `.delete`
- Desk actions: `library.issue`, `library.return`, `library.renew`, `library.mark_lost`
- Reports: `library.reports.view`

Default roles: none. `LibraryPermissionSeeder` (needs `spatie/laravel-permission`) creates all permissions and grants them to roles named in `grant_to_roles`, which is empty by default. Without spatie, each permission falls back to a truthy `is_admin` attribute on the user.

## Configuration

Publish: `php artisan vendor:publish --tag=classivo-library-config` (translations: `classivo-library-lang`). File: `config/classivo-library.php`.

| Key | Default | Meaning |
|---|---|---|
| `student_model` | `Classivo\Students\Models\Student` | Model for student members |
| `staff_model` | `Classivo\Hr\Models\Staff` | Model for staff members |
| `disk` | `public` (env `CLASSIVO_LIBRARY_DISK`) | Disk for covers and eBook files |
| `defaults.fine_per_day` | `1` | Fine per late day when the branch has no rule |
| `defaults.issue_duration_days` | `14` | Loan days |
| `defaults.grace_days` | `0` | Days without fine |
| `defaults.max_books` | `3` | Books a member may hold |
| `defaults.renewal_limit` | `2` | Renewals allowed |
| `hold_days` | `7` | Days a fulfilled hold waits on the shelf |
| `define_gates` | `true` | `is_admin` fallback gates when spatie is absent |
| `grant_to_roles` | `[]` | Roles the seeder grants every permission |
| `filament` | `true` | TODO: this key is in config but its use was not found in code |

No console commands.

## Events

Emitted: none. Fines are stored on the issue row; add your own listener or query to bill them.

Listened: none.

## Install

```
composer require classivo/library
php artisan migrate
```

Register the plugin:

```php
$panel->plugin(\Classivo\Library\LibraryPlugin::make())
```

Requires `classivo/core` and `filament/filament`. Install `classivo/students` for student members and `classivo/hr` for staff members. Install `spatie/laravel-permission` to grant roles. Optional demo data: `Classivo\Library\Database\Seeders\LibrarySeeder`.

## Known limitations

- Fines are recorded only. No billing, no accounting, no payment.
- No panel screen for holds (reservations). The service class has `reserve`, `fulfilReservation` and `cancelReservation`.
- TODO: confirm whether there is a portal view for students or an eBook download counter UI.
