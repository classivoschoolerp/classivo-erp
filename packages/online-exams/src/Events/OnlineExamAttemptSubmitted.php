<?php

namespace Classivo\OnlineExams\Events;

use Classivo\OnlineExams\Models\OnlineExam;
use Classivo\OnlineExams\Models\OnlineExamAttempt;
use Illuminate\Foundation\Events\Dispatchable;

/** Fired after an attempt was submitted and auto-graded (by the student or by timer expiry). */
class OnlineExamAttemptSubmitted
{
    use Dispatchable;

    public function __construct(
        public readonly OnlineExam $exam,
        public readonly OnlineExamAttempt $attempt,
        public readonly bool $autoSubmitted,
    ) {}
}
