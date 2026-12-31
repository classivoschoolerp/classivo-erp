<?php

namespace Classivo\Communication\Support;

use Classivo\Core\Models\ClassTeacher;
use Classivo\Hr\Models\Staff;
use Classivo\Students\Models\Guardian;
use Classivo\Students\Models\Student;
use Illuminate\Support\Collection;

/**
 * Resolves what the signed-in user is in the school: a teacher (Staff row linked
 * through user_id), a student, or a guardian, and which students / class
 * sections they can see. The self-service pages are built on this.
 */
class Actor
{
    public static function userId(): ?int
    {
        return auth()->id() === null ? null : (int) auth()->id();
    }

    public static function staff(): ?Staff
    {
        $id = static::userId();

        return $id === null ? null : Staff::query()->where('user_id', $id)->first();
    }

    public static function student(): ?Student
    {
        $id = static::userId();

        return $id === null ? null : Student::query()->where('user_id', $id)->first();
    }

    public static function guardian(): ?Guardian
    {
        $id = static::userId();

        return $id === null ? null : Guardian::query()->where('user_id', $id)->first();
    }

    /** Role names held by the user (empty without spatie). */
    public static function roleNames(): array
    {
        $user = auth()->user();

        if ($user === null || ! method_exists($user, 'getRoleNames')) {
            return [];
        }

        return $user->getRoleNames()->all();
    }

    /** @return Collection<int, Student> the guardian's children */
    public static function children(): Collection
    {
        $guardian = static::guardian();

        return $guardian ? $guardian->students()->where('students.status', 'active')->get() : collect();
    }

    /** @return array<int, int> class sections a student belongs to */
    public static function studentSectionIds(?Student $student): array
    {
        if ($student === null) {
            return [];
        }

        return array_values(array_filter([$student->class_section_id ? (int) $student->class_section_id : null]));
    }

    /** @return array<int, int> class sections a teacher is assigned to (class-teacher table, plus the timetable when installed) */
    public static function teacherSectionIds(): array
    {
        $id = static::userId();

        if ($id === null) {
            return [];
        }

        $sections = ClassTeacher::query()->where('teacher_id', $id)->pluck('class_section_id')->map(fn ($v): int => (int) $v)->all();

        return array_values(array_unique(array_merge($sections, TimetableLookup::sectionIdsForTeacher($id))));
    }
}
