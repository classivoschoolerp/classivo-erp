<?php

namespace Classivo\Library\Exceptions;

use RuntimeException;

/**
 * Domain error for library lending rule violations — e.g. issuing an unavailable
 * book, exceeding a member's borrow limit or renewing past the renewal limit
 * (spec §16 "Issue / Return Book" validations).
 */
class LibraryException extends RuntimeException
{
    //
}
