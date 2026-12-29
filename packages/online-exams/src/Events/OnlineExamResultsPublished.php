<?php

namespace Classivo\OnlineExams\Events;

use Classivo\OnlineExams\Models\OnlineExam;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired when the results of an online exam are published. A results or notification
 * module can listen to copy scores into report cards or tell guardians.
 */
class OnlineExamResultsPublished
{
    use Dispatchable;

    public function __construct(public readonly OnlineExam $exam) {}
}
