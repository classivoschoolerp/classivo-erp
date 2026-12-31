<?php

namespace Classivo\Communication\Console;

use Classivo\Communication\Communication\Recipient;
use Classivo\Communication\Models\NotificationSetting;
use Classivo\Communication\Services\CommunicationService;
use Classivo\Hr\Models\Staff;
use Classivo\Students\Models\Student;
use Illuminate\Console\Command;

/**
 * communication:birthday-wishes. Wishes today's birthdays (active students and
 * staff) on the channels enabled for the `birthday` event. The sweep spans every
 * school; each recipient's own school_id gates the notification settings.
 */
class SendBirthdayWishes extends Command
{
    protected $signature = 'communication:birthday-wishes';

    protected $description = "Send birthday wishes to today's students and staff.";

    public function handle(CommunicationService $service): int
    {
        // A cheap, cross-school bail-out only; the real per-school gate is in dispatchEvent().
        if (! NotificationSetting::enabledForAnySchool('birthday')) {
            $this->info('Birthday wishes are disabled in Notification Settings.');

            return self::SUCCESS;
        }

        $today = now();
        $sent = 0;

        $students = Student::query()->where('status', 'active')->whereNotNull('date_of_birth')
            ->whereMonth('date_of_birth', $today->month)->whereDay('date_of_birth', $today->day)->get();

        foreach ($students as $student) {
            $sent += $service->dispatchEvent('birthday', collect([Recipient::fromStudent($student)]), ['name' => $student->full_name], $this->meta($student))->count();
        }

        $staff = Staff::query()->where('status', 'active')->whereNotNull('date_of_birth')
            ->whereMonth('date_of_birth', $today->month)->whereDay('date_of_birth', $today->day)->get();

        foreach ($staff as $member) {
            $sent += $service->dispatchEvent('birthday', collect([Recipient::fromStaff($member)]), ['name' => $member->full_name], $this->meta($member))->count();
        }

        $this->info("Sent {$sent} birthday message(s) to {$students->count()} student(s) and {$staff->count()} staff.");

        return self::SUCCESS;
    }

    /** @return array<string, mixed> */
    private function meta(object $person): array
    {
        return [
            'school_id' => $person->school_id,
            'branch_id' => $person->branch_id,
            'fallback' => [
                'subject' => __('classivo-communication::communication.birthday.subject'),
                'body' => __('classivo-communication::communication.birthday.body', ['name' => $person->full_name]),
            ],
        ];
    }
}
