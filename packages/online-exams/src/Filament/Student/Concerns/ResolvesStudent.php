<?php

namespace Classivo\OnlineExams\Filament\Student\Concerns;

use Classivo\Students\Models\Student;

/**
 * The student owned by the signed-in user (students.user_id). Resolved on every request from
 * the session, never from client-supplied state.
 */
trait ResolvesStudent
{
    protected ?Student $resolvedStudent = null;

    protected bool $studentResolved = false;

    public function currentStudent(): ?Student
    {
        if (! $this->studentResolved) {
            $this->studentResolved = true;
            $this->resolvedStudent = auth()->id()
                ? Student::query()->where('user_id', auth()->id())->first()
                : null;
        }

        return $this->resolvedStudent;
    }
}
