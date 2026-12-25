<?php

namespace Classivo\Transport\Tests\Support;

use Classivo\Students\Models\Student;

/**
 * Test fixture only. The real Student model ships in the students package; when
 * it is not installed, define a minimal stand-in so the transport tests still run.
 */
class StudentFixture
{
    public static function ensure(): void
    {
        if (class_exists(Student::class)) {
            return;
        }

        eval(<<<'PHP'
        namespace Classivo\Students\Models;

        class Student extends \Illuminate\Database\Eloquent\Model
        {
            protected $guarded = [];

            public function getFullNameAttribute(): string
            {
                return trim($this->first_name.' '.$this->last_name);
            }
        }
        PHP);
    }

    public static function make(int $schoolId, int $branchId, string $admissionNo, string $first = 'Sam'): Student
    {
        self::ensure();

        return Student::create([
            'school_id' => $schoolId,
            'branch_id' => $branchId,
            'admission_no' => $admissionNo,
            'first_name' => $first,
            'last_name' => 'Doe',
        ]);
    }
}
