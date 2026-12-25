<?php

namespace Classivo\Transport\Services;

use Classivo\Students\Models\Guardian;
use Classivo\Transport\Contracts\ResolvesGuardianChildren;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Default resolver: students of every guardian record whose user_id is this user.
 */
class StudentsGuardianChildResolver implements ResolvesGuardianChildren
{
    public function studentIdsFor(Authenticatable $user): array
    {
        if (! class_exists(Guardian::class)) {
            return [];
        }

        return Guardian::query()
            ->where('user_id', $user->getAuthIdentifier())
            ->with('students:students.id')
            ->get()
            ->flatMap(fn (Guardian $g) => $g->students->pluck('id'))
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
