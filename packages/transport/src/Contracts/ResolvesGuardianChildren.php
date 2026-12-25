<?php

namespace Classivo\Transport\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Which students may this signed-in user follow on the "Where is my bus" page?
 * The default implementation reads guardians linked to the user (students
 * package). Bind your own to use another parent/student model. Returning an
 * empty list (the safe default for unknown users) shows nothing.
 */
interface ResolvesGuardianChildren
{
    /** @return list<int> student ids */
    public function studentIdsFor(Authenticatable $user): array;
}
