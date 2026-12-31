<?php

namespace Classivo\Communication\Console;

use Classivo\Communication\Communication\Recipient;
use Classivo\Communication\Models\NotificationSetting;
use Classivo\Communication\Services\CommunicationService;
use Classivo\Students\Models\Guardian;
use Classivo\Students\Models\Student;
use Classivo\Students\Services\AttendanceService;
use Illuminate\Console\Command;

/**
 * communication:low-attendance. Alerts the student and the primary guardian when
 * attendance over the trailing window is below the threshold (computed by
 * classivo/students' AttendanceService). Students with no countable days are skipped.
 */
class SendLowAttendanceAlerts extends Command
{
    protected $signature = 'communication:low-attendance {--threshold=75 : Minimum acceptable attendance %} {--days=30 : Trailing window in days}';

    protected $description = 'Alert guardians of students whose attendance is below the threshold.';

    public function handle(AttendanceService $attendance, CommunicationService $service): int
    {
        // A cheap, cross-school bail-out only; the real per-school gate is in dispatchEvent().
        if (! NotificationSetting::enabledForAnySchool('low_attendance')) {
            $this->info('Low-attendance alerts are disabled in Notification Settings.');

            return self::SUCCESS;
        }

        $threshold = (float) $this->option('threshold');
        $from = now()->subDays((int) $this->option('days'))->toDateString();
        $to = now()->toDateString();
        $alerted = 0;

        Student::query()->where('status', 'active')->chunkById(200, function ($students) use ($attendance, $service, $threshold, $from, $to, &$alerted): void {
            foreach ($students as $student) {
                $summary = $attendance->summary($student->id, $from, $to);

                if ($summary['countable'] === 0 || $summary['percentage'] >= $threshold) {
                    continue;
                }

                $recipients = collect([Recipient::fromStudent($student)]);

                if (($guardian = $student->primaryGuardian()) instanceof Guardian) {
                    $recipients->push(Recipient::fromGuardian($guardian, $student));
                }

                $service->dispatchEvent('low_attendance', $recipients, ['percentage' => $summary['percentage']], [
                    'school_id' => $student->school_id,
                    'branch_id' => $student->branch_id,
                    'fallback' => [
                        'subject' => __('classivo-communication::communication.low_attendance.subject'),
                        'body' => __('classivo-communication::communication.low_attendance.body', ['name' => $student->full_name, 'percentage' => $summary['percentage']]),
                    ],
                ]);

                $alerted++;
            }
        });

        $this->info("Low-attendance alerts sent for {$alerted} student(s).");

        return self::SUCCESS;
    }
}
