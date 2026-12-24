# classivo/library

Library module for Classivo ERP: book catalogue and categories, library members
(students or staff), issue / return / renew / mark lost, a reservation queue,
per-branch fine rules, eBooks, a CSV book importer and library reports, as
Laravel models, a service class and a Filament 4 plugin.

Fines are **recorded only** (`book_issues.fine`). The package does not post to
accounting or collect payment; read the issue rows (or add your own listener)
to bill them.

```php
$panel->plugin(\Classivo\Library\LibraryPlugin::make());
```

Lending rules live in `Classivo\Library\Services\LibraryService`
(`issue`, `returnBook`, `renew`, `markLost`, `reserve`, `fulfilReservation`,
`cancelReservation`, `computeFine`). Configuration: `config/classivo-library.php`.

MIT licensed. Copyright (c) 2026 PRS CloudTech Private Limited.
