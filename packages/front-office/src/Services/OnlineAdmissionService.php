<?php

namespace Classivo\FrontOffice\Services;

use Classivo\Core\Models\Branch;
use Classivo\FrontOffice\Events\OnlineAdmissionFeePaid;
use Classivo\FrontOffice\Events\OnlineAdmissionSubmitted;
use Classivo\FrontOffice\Exceptions\FrontOfficeException;
use Classivo\FrontOffice\Models\OnlineAdmission;
use Classivo\Students\Models\Student;
use Classivo\Students\Services\StudentAdmissionService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * The single code path for the online admission flow.
 *
 *  - apply():    create an application from the public form's data (unpaid; fee from config).
 *  - markPaid(): staff record the application fee as received; fires OnlineAdmissionFeePaid.
 *  - convert():  turn an application into a student through StudentAdmissionService.
 *
 * There is no payment gateway: the fee is collected offline and recorded with markPaid().
 */
class OnlineAdmissionService
{
    public function __construct(private StudentAdmissionService $admissions) {}

    /** @param  array<string, mixed>  $data */
    public function apply(array $data): OnlineAdmission
    {
        $schoolId = current_school_id();

        $branchId = current_branch_id() ?? Branch::query()->withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->value('id');

        $fee = (float) config('classivo-front-office.admission.application_fee', 0);

        $attributes = array_merge(Arr::only($data, [
            'first_name', 'last_name', 'gender', 'date_of_birth', 'email', 'phone',
            'class_id', 'guardian_name', 'guardian_phone', 'address', 'previous_school', 'extra',
        ]), [
            'school_id' => $schoolId,
            'branch_id' => $branchId,
            'source' => $data['source'] ?? 'website',
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'application_fee' => $fee > 0 ? $fee : null,
        ]);

        // Concurrent submissions can race to the same application_no; the unique index
        // rejects the loser and a fresh model re-runs the numbering.
        for ($attempt = 1; ; $attempt++) {
            try {
                $application = OnlineAdmission::create($attributes);
                break;
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }

        OnlineAdmissionSubmitted::dispatch(
            $application->id,
            $application->application_no,
            $fee,
            (int) $application->school_id,
            $application->branch_id ? (int) $application->branch_id : null,
        );

        return $application;
    }

    /** Record the application fee as received (idempotent guard: a paid application throws). */
    public function markPaid(OnlineAdmission $application, ?string $reference = null): OnlineAdmission
    {
        if ($application->isPaid()) {
            throw FrontOfficeException::alreadyPaid();
        }

        $application->forceFill([
            'payment_status' => 'paid',
            'payment_reference' => $reference,
            'paid_at' => now(),
        ])->save();

        OnlineAdmissionFeePaid::dispatch(
            $application->id,
            $application->application_no,
            (float) ($application->application_fee ?? 0),
            $reference,
            (int) $application->school_id,
            $application->branch_id ? (int) $application->branch_id : null,
        );

        return $application;
    }

    /**
     * Approve and convert an application to a student. Idempotent: an already-converted
     * application returns its student. The row is locked inside the transaction so two
     * simultaneous approvals cannot admit the same applicant twice.
     */
    public function convert(OnlineAdmission $application, ?int $classId = null, ?int $sectionId = null): Student
    {
        return DB::transaction(function () use ($application, $classId, $sectionId): Student {
            $locked = OnlineAdmission::query()
                ->whereKey($application->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->converted_student_id) {
                $application->setRawAttributes($locked->getAttributes(), true);

                return $locked->convertedStudent()->firstOrFail();
            }

            $classId ??= $locked->class_id;

            if (! $classId) {
                throw FrontOfficeException::noClass();
            }

            $student = $this->admissions->admit([
                'first_name' => $locked->first_name,
                'last_name' => $locked->last_name,
                'gender' => $locked->gender,
                'date_of_birth' => $locked->date_of_birth?->toDateString(),
                'email' => $locked->email,
                'mobile' => $locked->phone,
                'current_address' => $locked->address,
                'previous_school_name' => $locked->previous_school,
                'class_id' => $classId,
                'section_id' => $sectionId,
                'guardian' => array_filter([
                    'name' => $locked->guardian_name,
                    'phone' => $locked->guardian_phone,
                    'relation' => 'other',
                ]),
            ]);

            $locked->forceFill([
                'status' => 'enrolled',
                'reviewed_at' => now(),
                'converted_student_id' => $student->id,
            ])->save();

            $application->setRawAttributes($locked->getAttributes(), true);

            return $student;
        });
    }
}
