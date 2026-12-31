<?php

/*
|--------------------------------------------------------------------------
| Classivo communication module
|--------------------------------------------------------------------------
|
| Built-in channels: mail (Laravel Mail) and database notifications ("in_app").
| SMS and WhatsApp go through a driver interface; only the `log` driver ships.
| It records the message in communication_logs and writes a log line, nothing
| leaves the server. Register a real gateway from your own code:
|
|     app(\Classivo\Communication\Communication\ChannelManager::class)
|         ->extend('sms', 'my-gateway', fn () => new MySmsGateway());
|
| and set CLASSIVO_SMS_DRIVER=my-gateway.
*/

return [

    // Without spatie/laravel-permission every ability falls back to a truthy
    // `is_admin` attribute on the user. With spatie nothing is defined here.
    'define_gates' => true,

    // Role names that receive every communication permission when the
    // CommunicationPermissionSeeder runs (the roles must already exist).
    'grant_to_roles' => [],

    // Queue name for the per-message send jobs (null = default queue).
    'queue' => env('CLASSIVO_COMMUNICATION_QUEUE'),

    // Characters that count as one SMS credit.
    'sms_credit_length' => 160,

    'channels' => [
        'sms' => ['driver' => env('CLASSIVO_SMS_DRIVER', 'log'), 'from' => env('CLASSIVO_SMS_FROM')],
        'whatsapp' => ['driver' => env('CLASSIVO_WHATSAPP_DRIVER', 'log'), 'from' => env('CLASSIVO_WHATSAPP_FROM')],
        'email' => [
            'mailer' => env('CLASSIVO_COMMUNICATION_MAILER'), // null = the default mailer
            'from' => [
                'address' => env('MAIL_FROM_ADDRESS'),
                'name' => env('MAIL_FROM_NAME'),
            ],
        ],
    ],

    // Timetable-based teacher lookup: 'auto' uses classivo/timetable when it is installed,
    // false ignores it and reads only the class-teacher table.
    'timetable' => env('CLASSIVO_COMMUNICATION_TIMETABLE', 'auto'),

    // Optional models a task can point at through related_type/related_id.
    'task_related' => [
        // 'exam_schedule' => \Classivo\Exams\Models\ExamSchedule::class,
        // 'event' is always available.
    ],

    // Roles whose members are treated as "back office" for an Admin audience.
    'dedicated_panel_roles' => ['Student', 'Parent / Guardian', 'Teacher', 'Class Teacher'],

    // Role notified about new feedback and overdue tasks.
    'admin_role' => 'Super Admin',
];
