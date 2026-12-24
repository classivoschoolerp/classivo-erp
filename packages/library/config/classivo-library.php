<?php

return [

    /*
    | Models a library member can point at. Defaults match the Classivo
    | students and HR packages; override to use your own.
    */
    'student_model' => 'Classivo\\Students\\Models\\Student',
    'staff_model' => 'Classivo\\Hr\\Models\\Staff',

    /*
    | Filesystem disk used for book covers, eBook files and eBook covers.
    */
    'disk' => env('CLASSIVO_LIBRARY_DISK', 'public'),

    /*
    | Fallback lending rules when a branch has no active fine rule yet.
    */
    'defaults' => [
        'fine_per_day' => 1,
        'issue_duration_days' => 14,
        'grace_days' => 0,
        'max_books' => 3,
        'renewal_limit' => 2,
    ],

    /* How long a fulfilled reservation waits on the hold shelf. */
    'hold_days' => 7,

    /*
    | Without spatie/laravel-permission, abilities fall back to `is_admin` on the user.
    | With it installed, nothing is defined (deny by default).
    */
    'define_gates' => true,

    /* Roles (by name) that LibraryPermissionSeeder grants every library permission. */
    'grant_to_roles' => [],

    /* Register the Filament resources and pages through LibraryPlugin. */
    'filament' => true,
];
