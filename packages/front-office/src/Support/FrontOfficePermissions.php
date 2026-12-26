<?php

namespace Classivo\FrontOffice\Support;

/**
 * Permission names used by the front office UI. Plain Laravel ability strings, so
 * they work with spatie/laravel-permission (see FrontOfficePermissionSeeder) or your
 * own Gate. Deny by default: a user without the permission cannot see or use the screen.
 *
 * Without spatie/laravel-permission the provider defines each ability as "user has a
 * truthy is_admin attribute" (config `classivo-front-office.define_gates`); with
 * spatie installed nothing is defined, so only explicitly granted permissions pass.
 */
class FrontOfficePermissions
{
    /** Resource key => permission prefix. Each gets view / create / update / delete. */
    public const RESOURCES = [
        'enquiries' => 'front_office.enquiries',
        'enquiry_sources' => 'front_office.enquiry_sources',
        'enquiry_references' => 'front_office.enquiry_references',
        'visit_purposes' => 'front_office.visit_purposes',
        'visitors' => 'front_office.visitors',
        'gate_passes' => 'front_office.gate_passes',
        'phone_calls' => 'front_office.phone_calls',
        'postal_records' => 'front_office.postal_records',
        'invitee_events' => 'front_office.invitee_events',
        'online_admissions' => 'front_office.online_admissions',
        'contact_enquiries' => 'front_office.contact_enquiries',
    ];

    public const ENQUIRY_FOLLOWUP = 'front_office.enquiries.followup';

    public const ENQUIRY_CHANGE_STATUS = 'front_office.enquiries.change_status';

    public const VISITOR_CHECK_OUT = 'front_office.visitors.check_out';

    public const VISITOR_NOTIFY = 'front_office.visitors.notify';

    public const GATE_PASS_PROCESS = 'front_office.gate_passes.process';

    public const INVITEES_MANAGE = 'front_office.invitees.manage';

    public const INVITEES_CHECK_IN = 'front_office.invitees.check_in';

    public const ADMISSION_REVIEW = 'front_office.online_admissions.review';

    public const ADMISSION_CONVERT = 'front_office.online_admissions.convert';

    public const ADMISSION_MARK_PAID = 'front_office.online_admissions.mark_paid';

    public const VISITOR_PRINT = 'front_office.visitors.print';

    public const GATE_PASS_PRINT = 'front_office.gate_passes.print';

    public const INVITEES_BULK_ADD = 'front_office.invitees.bulk_add';

    public const ENQUIRY_STATS = 'front_office.enquiries.stats';

    /** @return list<string> */
    public static function all(): array
    {
        $names = [];

        foreach (self::RESOURCES as $prefix) {
            foreach (['view', 'create', 'update', 'delete'] as $ability) {
                $names[] = $prefix.'.'.$ability;
            }
        }

        return array_merge($names, [
            self::ENQUIRY_FOLLOWUP,
            self::ENQUIRY_CHANGE_STATUS,
            self::VISITOR_CHECK_OUT,
            self::VISITOR_NOTIFY,
            self::GATE_PASS_PROCESS,
            self::INVITEES_MANAGE,
            self::INVITEES_CHECK_IN,
            self::ADMISSION_REVIEW,
            self::ADMISSION_CONVERT,
            self::ADMISSION_MARK_PAID,
            self::VISITOR_PRINT,
            self::GATE_PASS_PRINT,
            self::INVITEES_BULK_ADD,
            self::ENQUIRY_STATS,
        ]);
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
