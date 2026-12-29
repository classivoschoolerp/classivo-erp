<?php

return [

    /*
    | Permission abilities. Deny by default: unless the host app defines a Gate for the
    | ability, it is granted only to users holding the spatie/laravel-permission
    | permission of the same name (create it and assign it to a role).
    */
    'abilities' => [
        'manage_questions' => 'online_exam.manage_questions', // question bank, groups, levels
        'manage_exams' => 'online_exam.manage_exams',         // create/edit/delete online exams, attach questions
        'view_results' => 'online_exam.view_results',         // attempts, scores, ranks
        'grade' => 'online_exam.grade',                       // manual grading of descriptive answers
        'publish_results' => 'online_exam.publish_results',   // publish / unpublish results
        'take' => 'online_exam.take',                         // student panel: sit exams
        'view_child_results' => 'online_exam.view_child_results', // guardian panel: read-only published results
    ],

    /*
    | Seconds of grace after the deadline during which a late save is still accepted
    | (network latency). Past it the attempt is auto-submitted instead.
    */
    'grace_seconds' => 5,

    /*
    | Register online-exams:auto-submit on the scheduler (every minute).
    */
    'schedule_auto_submit' => true,

    /*
    | Question paper / answer key PDF routes: URL prefix and extra middleware. `web`, `auth`
    | and core's ResolveTenantContext are always applied; records are also looked up with
    | an explicit school filter.
    */
    'route_prefix' => 'online-exams',
    'route_middleware' => [],
];
