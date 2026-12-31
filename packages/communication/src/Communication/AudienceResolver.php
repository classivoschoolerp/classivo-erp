<?php

namespace Classivo\Communication\Communication;

use Classivo\Communication\Support\RoleHolders;
use Classivo\Hr\Models\Staff;
use Classivo\Students\Models\Guardian;
use Classivo\Students\Models\Student;
use Illuminate\Support\Collection;

/**
 * Turns an audience envelope into a flat collection of {@see Recipient}s.
 *
 *   [
 *     'type' => 'all_students' | 'all_guardians' | 'all_staff' | 'role'
 *             | 'class_section' | 'students' | 'staff' | 'custom',
 *     'recipient_kind'    => 'students' | 'guardians',  // for class_section / students
 *     'class_section_ids' => [int, ...],
 *     'student_ids'       => [int, ...],
 *     'staff_ids'         => [int, ...],
 *     'role'              => 'Teacher',                 // spatie role name
 *     'custom'            => ['a@example.com', '99999...'],   // or a comma/newline string
 *   ]
 *
 * Queries run under the active tenant scope, so recipients are always in-school.
 */
class AudienceResolver
{
    /**
     * @param  array<string, mixed>  $audience
     * @return Collection<int, Recipient>
     */
    public function resolve(array $audience): Collection
    {
        $type = $audience['type'] ?? 'custom';

        return match ($type) {
            'all_students' => $this->students($this->activeStudents()->all(), $audience),
            'all_guardians', 'all_parents' => $this->guardiansOf($this->activeStudents()->all()),
            'all_staff' => $this->staff(Staff::query()->where('status', 'active')->get()->all()),
            'role' => $this->role((string) ($audience['role'] ?? '')),
            'class_section' => $this->classSection($audience),
            'students' => $this->students(
                Student::query()->whereIn('id', $audience['student_ids'] ?? [])->get()->all(),
                $audience,
            ),
            'staff' => $this->staff(Staff::query()->whereIn('id', $audience['staff_ids'] ?? [])->get()->all()),
            'custom' => $this->custom($audience['custom'] ?? []),
            default => collect(),
        };
    }

    /** @return Collection<int, Student> */
    private function activeStudents(): Collection
    {
        return Student::query()->where('status', 'active')->get();
    }

    /**
     * @param  array<int, Student>  $students
     * @param  array<string, mixed>  $audience
     * @return Collection<int, Recipient>
     */
    private function students(array $students, array $audience): Collection
    {
        if (($audience['recipient_kind'] ?? 'students') === 'guardians') {
            return $this->guardiansOf($students);
        }

        return collect($students)->map(fn (Student $s): Recipient => Recipient::fromStudent($s))->values();
    }

    /**
     * @param  array<int, Student>  $students
     * @return Collection<int, Recipient>
     */
    private function guardiansOf(array $students): Collection
    {
        $recipients = collect();

        foreach ($students as $student) {
            $guardian = $student->primaryGuardian();

            if ($guardian instanceof Guardian) {
                $recipients->push(Recipient::fromGuardian($guardian, $student));
            }
        }

        return $recipients->unique(fn (Recipient $r): string => $r->type.':'.$r->id)->values();
    }

    /**
     * @param  array<int, Staff>  $staff
     * @return Collection<int, Recipient>
     */
    private function staff(array $staff): Collection
    {
        return collect($staff)->map(fn (Staff $s): Recipient => Recipient::fromStaff($s))->values();
    }

    /** @return Collection<int, Recipient> */
    private function role(string $role): Collection
    {
        return RoleHolders::of($role)
            ->map(fn ($u): Recipient => Recipient::fromUser($u))
            ->values();
    }

    /**
     * @param  array<string, mixed>  $audience
     * @return Collection<int, Recipient>
     */
    private function classSection(array $audience): Collection
    {
        $students = Student::query()
            ->where('status', 'active')
            ->whereIn('class_section_id', $audience['class_section_ids'] ?? [])
            ->get()
            ->all();

        return $this->students($students, $audience);
    }

    /**
     * @param  array<int, string>|string  $custom
     * @return Collection<int, Recipient>
     */
    private function custom(array|string $custom): Collection
    {
        if (is_string($custom)) {
            $custom = preg_split('/[\s,;]+/', $custom) ?: [];
        }

        return collect($custom)
            ->map(fn ($a): string => trim((string) $a))
            ->filter()
            ->unique()
            ->map(fn (string $a): Recipient => Recipient::custom($a))
            ->values();
    }
}
