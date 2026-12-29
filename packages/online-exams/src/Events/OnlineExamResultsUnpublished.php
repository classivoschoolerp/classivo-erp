<?php

namespace Classivo\OnlineExams\Events;

use Classivo\OnlineExams\Models\OnlineExam;
use Illuminate\Foundation\Events\Dispatchable;

/** Fired when the results of an online exam are withdrawn again. */
class OnlineExamResultsUnpublished
{
    use Dispatchable;

    public function __construct(public readonly OnlineExam $exam) {}
}
