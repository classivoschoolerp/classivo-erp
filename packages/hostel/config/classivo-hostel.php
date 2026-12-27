<?php

return [

    /* Model allocations point at. The default is the Classivo students package. */
    'student_model' => 'Classivo\\Students\\Models\\Student',

    /* Filesystem disk for hostel images. */
    'disk' => env('CLASSIVO_HOSTEL_DISK', 'public'),

    /*
    | Without spatie/laravel-permission, abilities fall back to `is_admin` on the user.
    | With it installed, nothing is defined (deny by default).
    */
    'define_gates' => true,

    /* Roles (by name) that HostelPermissionSeeder grants every hostel permission. */
    'grant_to_roles' => [],
];
