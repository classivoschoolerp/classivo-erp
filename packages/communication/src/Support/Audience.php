<?php

namespace Classivo\Communication\Support;

use Classivo\Core\Models\ClassSection;

/**
 * Shared targeting vocabulary for notices and calendar events. Both persist a
 * JSON envelope {roles:[], class_section_ids:[]}.
 */
class Audience
{
    /** Targetable audiences: stored key => translation key. */
    public const ROLES = [
        'Admin' => 'admin',
        'Teacher' => 'teacher',
        'Student' => 'student',
        'Parent / Guardian' => 'parent',
        'Public' => 'public',
    ];

    /** @return array<string, string> */
    public static function roleOptions(): array
    {
        $out = [];
        foreach (self::ROLES as $key => $label) {
            $out[$key] = __('classivo-communication::communication.audience.'.$label);
        }

        return $out;
    }

    /** @return array<int, string> */
    public static function classSectionOptions(): array
    {
        return ClassSection::query()
            ->with(['schoolClass', 'section'])
            ->get()
            ->mapWithKeys(fn (ClassSection $cs): array => [$cs->id => $cs->name])
            ->all();
    }
}
