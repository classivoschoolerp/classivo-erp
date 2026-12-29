<?php

namespace Classivo\OnlineExams\Events;

use Classivo\OnlineExams\Models\OnlineExam;
use Classivo\OnlineExams\Models\OnlineExamAttempt;
use Illuminate\Foundation\Events\Dispatchable;

/** Fired after a descriptive answer was graded manually and the attempt was re-tallied. */
class OnlineExamAttemptGraded
{
    use Dispatchable;

    public function __construct(
        public readonly OnlineExam $exam,
        public readonly OnlineExamAttempt $attempt,
    ) {}
}
