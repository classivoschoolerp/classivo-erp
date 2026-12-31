<?php

namespace Classivo\Communication\Services;

use Classivo\Communication\Communication\Recipient;
use Classivo\Communication\Models\Diary;
use Classivo\Communication\Models\DiaryAcknowledgement;
use Classivo\Students\Models\Guardian;
use Classivo\Students\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The one place that answers "who is this diary entry for, and which of them has
 * signed it".
 *
 * An acknowledgement is keyed by USER (the account that tapped it), but the
 * tracker a class teacher reads is a roster of CHILDREN. A child may have two
 * guardian accounts and a login of their own, any of which can acknowledge on
 * their behalf, and one guardian account covers several children. A child counts
 * as ACKNOWLEDGED when ANY responsible account has acknowledged.
 */
class DiaryAudienceResolver
{
    /**
     * Responsible login accounts per audience student: guardians that have a
     * login, plus the student's own account when they have one.
     *
     * @param  array<int, int>  $studentIds
     * @return array<int, array<int, int>> student_id => [user_id, ...]
     */
    public function userIdsByStudent(array $studentIds): array
    {
        if ($studentIds === []) {
            return [];
        }

        $map = [];

        $rows = DB::table('student_guardian')
            ->join('guardians', 'guardians.id', '=', 'student_guardian.guardian_id')
            ->whereIn('student_guardian.student_id', $studentIds)
            ->whereNull('guardians.deleted_at')
            ->whereNotNull('guardians.user_id')
            ->get(['student_guardian.student_id as student_id', 'guardians.user_id as user_id']);

        foreach ($rows as $row) {
            $map[(int) $row->student_id][] = (int) $row->user_id;
        }

        $ownLogins = Student::query()->whereIn('id', $studentIds)->whereNotNull('user_id')->pluck('user_id', 'id');

        foreach ($ownLogins as $studentId => $userId) {
            $map[(int) $studentId][] = (int) $userId;
        }

        foreach ($map as $studentId => $userIds) {
            $map[$studentId] = array_values(array_unique($userIds));
        }

        return $map;
    }

    /**
     * Per-student acknowledgement state for one entry.
     *
     * @param  array<int, int>  $studentIds
     * @return array<int, array{status: string, read_at: ?string, acknowledged_at: ?string, by: ?string, remark: ?string}>
     */
    public function statusByStudent(Diary $diary, array $studentIds): array
    {
        $userMap = $this->userIdsByStudent($studentIds);

        $acks = DiaryAcknowledgement::query()
            ->where('diary_id', $diary->id)
            ->with('user')
            ->get()
            ->keyBy('user_id');

        $out = [];

        foreach ($studentIds as $studentId) {
            $best = null;

            foreach ($userMap[$studentId] ?? [] as $userId) {
                $ack = $acks->get($userId);

                if ($ack === null) {
                    continue;
                }

                // An acknowledgement always beats a bare read.
                if ($best === null || ($ack->acknowledged_at !== null && $best->acknowledged_at === null)) {
                    $best = $ack;
                }
            }

            $out[$studentId] = [
                'status' => match (true) {
                    $best?->acknowledged_at !== null => 'acknowledged',
                    $best?->read_at !== null => 'read',
                    default => 'pending',
                },
                'read_at' => optional($best?->read_at)->toIso8601String(),
                'acknowledged_at' => optional($best?->acknowledged_at)->toIso8601String(),
                'by' => $best?->user?->name,
                'remark' => $best?->parent_remark,
            ];
        }

        return $out;
    }

    /**
     * Headline counts over the WHOLE audience.
     *
     * @return array{audience: int, acknowledged: int, read: int, pending: int}
     */
    public function summary(Diary $diary): array
    {
        $studentIds = $diary->audienceStudentQuery()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $statuses = $this->statusByStudent($diary, $studentIds);

        $counts = ['acknowledged' => 0, 'read' => 0, 'pending' => 0];

        foreach ($statuses as $row) {
            $counts[$row['status']]++;
        }

        return ['audience' => count($studentIds)] + $counts;
    }

    /**
     * The families still owing an acknowledgement, as communication recipients.
     * Guardians first; a student with no guardian on file falls back to their own
     * record. Deduplicated by guardian, so a parent of three children in the same
     * section is nudged once.
     *
     * @return Collection<int, Recipient>
     */
    public function outstandingRecipients(Diary $diary): Collection
    {
        $students = $diary->audienceStudentQuery()->get();
        $studentIds = $students->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $statuses = $this->statusByStudent($diary, $studentIds);

        $outstanding = $students->filter(
            fn (Student $s): bool => ($statuses[(int) $s->id]['status'] ?? 'pending') !== 'acknowledged',
        );

        if ($outstanding->isEmpty()) {
            return collect();
        }

        $guardiansByStudent = $this->guardiansFor($outstanding->pluck('id')->all());

        $recipients = [];

        foreach ($outstanding as $student) {
            $guardians = $guardiansByStudent[(int) $student->id] ?? [];

            if ($guardians === []) {
                $recipients['student:'.$student->id] = Recipient::fromStudent($student);

                continue;
            }

            foreach ($guardians as $guardian) {
                $recipients['guardian:'.$guardian->id] = Recipient::fromGuardian($guardian, $student);
            }
        }

        return collect(array_values($recipients));
    }

    /**
     * @param  array<int, int>  $studentIds
     * @return array<int, array<int, Guardian>>
     */
    private function guardiansFor(array $studentIds): array
    {
        if ($studentIds === []) {
            return [];
        }

        $out = [];

        Guardian::query()
            ->whereHas('students', fn ($q) => $q->whereIn('students.id', $studentIds))
            ->with(['students' => fn ($q) => $q->whereIn('students.id', $studentIds)])
            ->get()
            ->each(function (Guardian $guardian) use (&$out): void {
                foreach ($guardian->students as $student) {
                    $out[(int) $student->id][] = $guardian;
                }
            });

        return $out;
    }
}
