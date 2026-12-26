<?php

namespace Classivo\FrontOffice\Exceptions;

use RuntimeException;

class FrontOfficeException extends RuntimeException
{
    public static function noClass(): self
    {
        return new self(__('classivo-front-office::front-office.errors.class_required'));
    }

    public static function alreadyPaid(): self
    {
        return new self(__('classivo-front-office::front-office.errors.already_paid'));
    }
}
