<?php

use Classivo\Core\Http\Middleware\ResolveTenantContext;

return [

    /*
    | Models the module points at. Defaults match the Classivo students and HR
    | packages. Staff is optional: without it the staff pickers are hidden.
    */
    'student_model' => 'Classivo\\Students\\Models\\Student',
    'staff_model' => 'Classivo\\Hr\\Models\\Staff',

    /*
    | Sources for invitee bulk-add. A source whose class does not exist is skipped (hidden
    | in the UI). Guardians come from classivo/students, staff from classivo/hr and alumni
    | from classivo/student-life; point them at your own models if you prefer.
    */
    'invitee_sources' => [
        'guardian' => 'Classivo\\Students\\Models\\Guardian',
        'staff' => 'Classivo\\Hr\\Models\\Staff',
        'alumni' => 'Classivo\\StudentLife\\Models\\Alumni',
    ],

    /* Filesystem disk for other front office files (kept for host apps; uploads use `attachments`). */
    'disk' => env('CLASSIVO_FRONT_OFFICE_DISK', 'public'),

    /*
    | Enquiry and postal attachments and visitor / ID photos: kept on a private disk and served only through
    | the authorised `classivo-front-office.attachment` route. PDF, JPEG and PNG only.
    */
    'attachments' => [
        'disk' => env('CLASSIVO_FRONT_OFFICE_PRIVATE_DISK', 'local'),
        'max_kb' => (int) env('CLASSIVO_FRONT_OFFICE_ATTACHMENT_MAX_KB', 5120),
        'mime_types' => ['application/pdf', 'image/jpeg', 'image/png'],
    ],

    'pdf' => [
        /* Middleware of the authenticated print routes (visitor pass, gate pass). */
        'middleware' => ['web', 'auth', ResolveTenantContext::class],
        'paper' => 'a5',
    ],

    /*
    | Public pages: online admission form + status lookup, contact form and the
    | invitation RSVP page. Set `enabled` to false to register no public routes.
    */
    'public' => [
        'enabled' => true,
        'prefix' => '',
        'middleware' => ['web', ResolveTenantContext::class],
        'throttle' => ['apply' => '10,1', 'status' => '6,1', 'contact' => '10,1', 'rsvp' => '20,1'],
    ],

    /* Online admission form. */
    'admission' => [
        'enabled' => env('CLASSIVO_ADMISSION_ENABLED', true),
        /* Optional fields shown on the form (first name is always asked). */
        'fields' => ['gender', 'date_of_birth', 'class_id', 'previous_school', 'email', 'phone', 'guardian_name', 'guardian_phone', 'address'],
        /*
        | Application fee. There is no payment gateway: the applicant is told to pay the
        | school, staff press "Mark paid", and an OnlineAdmissionFeePaid event fires.
        */
        'application_fee' => (float) env('CLASSIVO_ADMISSION_FEE', 0),
        'terms' => null,
        'success_message' => null,
        'status_lookup_enabled' => true,
    ],

    /*
    | Without spatie/laravel-permission, abilities fall back to `is_admin` on the user.
    | With it installed, nothing is defined (deny by default).
    */
    'define_gates' => true,

    /* Roles (by name) that FrontOfficePermissionSeeder grants every front office permission. */
    'grant_to_roles' => [],
];
