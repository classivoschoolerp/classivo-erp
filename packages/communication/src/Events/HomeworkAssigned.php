<?php

namespace Classivo\Communication\Events;

use Classivo\Communication\Models\Homework;
use Illuminate\Foundation\Events\Dispatchable;

/** Fired after homework has been created and its submissions fanned out to the roster. */
class HomeworkAssigned
{
    use Dispatchable;

    public function __construct(public Homework $homework) {}
}
