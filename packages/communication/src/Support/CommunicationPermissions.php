<?php

namespace Classivo\Communication\Support;

/**
 * Permission names used by the communication UI. They are plain Laravel ability
 * strings, so they work with spatie/laravel-permission (create them with
 * CommunicationPermissionSeeder and assign them to roles) or with your own
 * Gate/policies.
 *
 * Deny by default: a user without the permission cannot see or use the screen.
 * When spatie/laravel-permission is NOT installed, the provider defines each
 * ability as "the user has a truthy is_admin attribute" (config
 * `classivo-communication.define_gates`).
 */
class CommunicationPermissions
{
    /** Resource groups: each gets view|create|update|delete. */
    public const RESOURCES = [
        'communication.notices',
        'communication.events',
        'communication.email_templates',
        'communication.sms_templates',
        'communication.scheduled',
        'diary',
        'homework',
        'feedback.campaigns',
        'complaints',
        'complaint_types',
        'ptm',
        'tasks',
    ];

    public const SEND = 'communication.send';

    public const LOGS_VIEW = 'communication.logs.view';

    public const LOGS_DELETE = 'communication.logs.delete';

    public const MESSAGES = 'communication.messages';

    public const NOTIFICATION_SETTINGS = 'communication.notification_settings';

    public const HOMEWORK_EVALUATE = 'homework.evaluate';

    public const DIARY_PUBLISH = 'diary.publish';

    public const DIARY_REMIND = 'diary.remind';

    public const FEEDBACK_SUBMISSIONS_VIEW = 'feedback.submissions.view';

    public const FEEDBACK_SUBMISSIONS_REPLY = 'feedback.submissions.reply';

    public const FEEDBACK_SUBMISSIONS_RESOLVE = 'feedback.submissions.resolve';

    public const FEEDBACK_SUBMIT = 'feedback.submit';

    public const COMPLAINTS_RESOLVE = 'complaints.resolve';

    public const PTM_RESPOND = 'ptm.respond';

    public const PTM_REQUEST = 'ptm.request';

    public const TASKS_ASSIGN = 'tasks.assign';

    public const WORK_DASHBOARD = 'tasks.dashboard';

    public const HOMEWORK_REPORT = 'homework.reports.view';

    public const FEEDBACK_REPORTS = 'feedback.reports.view';

    /** Self-service panel areas (teacher / student / guardian panels). */
    public const PANEL_TEACHER = 'communication.panel.teacher';

    public const PANEL_STUDENT = 'communication.panel.student';

    public const PANEL_GUARDIAN = 'communication.panel.guardian';

    /** @return list<string> */
    public static function all(): array
    {
        $names = [
            self::SEND, self::LOGS_VIEW, self::LOGS_DELETE, self::MESSAGES, self::NOTIFICATION_SETTINGS,
            self::HOMEWORK_EVALUATE, self::DIARY_PUBLISH, self::DIARY_REMIND,
            self::FEEDBACK_SUBMISSIONS_VIEW, self::FEEDBACK_SUBMISSIONS_REPLY, self::FEEDBACK_SUBMISSIONS_RESOLVE,
            self::FEEDBACK_SUBMIT, self::COMPLAINTS_RESOLVE, self::PTM_RESPOND, self::PTM_REQUEST,
            self::TASKS_ASSIGN, self::WORK_DASHBOARD, self::HOMEWORK_REPORT, self::FEEDBACK_REPORTS,
            self::PANEL_TEACHER, self::PANEL_STUDENT, self::PANEL_GUARDIAN,
        ];

        foreach (self::RESOURCES as $prefix) {
            foreach (['view', 'create', 'update', 'delete'] as $ability) {
                $names[] = $prefix.'.'.$ability;
            }
        }

        return array_values(array_unique($names));
    }

    public static function can(string $permission): bool
    {
        return (bool) auth()->user()?->can($permission);
    }

    public static function authorize(string $permission): void
    {
        abort_unless(static::can($permission), 403);
    }
}
