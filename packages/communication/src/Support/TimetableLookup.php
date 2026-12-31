<?php

namespace Classivo\Communication\Support;

use Classivo\Timetable\Models\TimetablePeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Optional timetable-based teacher lookup. When classivo/timetable is installed
 * (config `classivo-communication.timetable` = 'auto', the default, or true) the
 * teachers of a class section are the class teachers PLUS everyone with a period
 * in that section's timetable. Without it only the class-teacher table is read.
 */
class TimetableLookup
{
    private const PERIOD = TimetablePeriod::class;

    public static function enabled(): bool
    {
        $setting = config('classivo-communication.timetable', 'auto');

        if ($setting === false || $setting === 'false' || $setting === 0) {
            return false;
        }

        return class_exists(self::PERIOD) && Schema::hasTable('timetable_periods');
    }

    /**
     * User ids of teachers with a period in any of the given class sections.
     *
     * @param  array<int, int>  $sectionIds
     * @return Collection<int, int>
     */
    public static function teacherUserIdsForSections(array $sectionIds): Collection
    {
        if (! static::enabled() || $sectionIds === []) {
            return collect();
        }

        $class = self::PERIOD;

        return $class::query()
            ->whereNotNull('teacher_id')
            ->where('is_break', false)
            ->whereHas('timetable', fn ($q) => $q->whereIn('class_section_id', $sectionIds))
            ->pluck('teacher_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();
    }

    /**
     * Class sections in which a user has at least one period.
     *
     * @return array<int, int>
     */
    public static function sectionIdsForTeacher(int $userId): array
    {
        if (! static::enabled()) {
            return [];
        }

        $class = self::PERIOD;

        return $class::query()
            ->where('teacher_id', $userId)
            ->where('is_break', false)
            ->with('timetable')
            ->get()
            ->pluck('timetable.class_section_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
