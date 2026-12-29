<?php

namespace Classivo\OnlineExams\Contracts;

use Classivo\OnlineExams\Models\OnlineExam;
use Classivo\Students\Models\Student;

/**
 * Optional hook consulted before a student may start an attempt. The default binding
 * allows everyone; a host (or a payments module) can bind its own implementation, for
 * example to require that the exam fee was paid.
 */
interface AttemptGate
{
    public function allows(OnlineExam $exam, Student $student): bool;
}
