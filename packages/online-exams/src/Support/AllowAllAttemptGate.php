<?php

namespace Classivo\OnlineExams\Support;

use Classivo\OnlineExams\Contracts\AttemptGate;
use Classivo\OnlineExams\Models\OnlineExam;
use Classivo\Students\Models\Student;

class AllowAllAttemptGate implements AttemptGate
{
    public function allows(OnlineExam $exam, Student $student): bool
    {
        return true;
    }
}
