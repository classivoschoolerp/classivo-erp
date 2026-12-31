<?php

namespace Classivo\Communication\Communication;

use Classivo\Hr\Models\Staff;
use Classivo\Students\Models\Guardian;
use Classivo\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;

/**
 * A resolved delivery target (student / guardian / staff / user / custom) with
 * the addresses used per channel and the shortcode context for rendering.
 */
class Recipient
{
    /** @param  array<string, mixed>  $shortcodes */
    public function __construct(
        public string $type,          // student | guardian | staff | user | custom
        public ?int $id,
        public string $name,
        public ?string $email = null,
        public ?string $phone = null,
        public array $shortcodes = [],
        public ?int $userId = null,   // linked login account (for in-app notifications)
    ) {}

    /** Phone for sms / whatsapp, email for email. */
    public function addressFor(string $channel): ?string
    {
        return match ($channel) {
            'email' => $this->email,
            'sms', 'whatsapp' => $this->phone,
            default => $this->email ?? $this->phone,
        };
    }

    /**
     * Shortcode context for this recipient, merged with the school name and the
     * caller's extras (the caller wins, so it can inject {amount}, {exam_name}, ...).
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public function shortcodeContext(array $extra = []): array
    {
        return array_merge(
            ['school_name' => config('classivo.school_name', config('app.name'))],
            $this->shortcodes,
            $extra,
        );
    }

    public static function fromStudent(Student $student): self
    {
        $classSection = $student->current_class_section;
        $guardian = $student->primaryGuardian();

        return new self(
            type: 'student',
            id: $student->id,
            name: $student->full_name,
            email: $student->email,
            phone: $student->mobile,
            shortcodes: [
                'student_name' => $student->full_name,
                'admission_no' => $student->admission_no,
                'roll' => $student->current_roll_no ?? $student->roll_no,
                'class' => $classSection?->schoolClass?->name,
                'section' => $classSection?->section?->name,
                'guardian_name' => $guardian?->name,
                'username' => $student->user?->email,
            ],
            userId: $student->user_id,
        );
    }

    public static function fromGuardian(Guardian $guardian, ?Student $student = null): self
    {
        $shortcodes = ['guardian_name' => $guardian->name];

        if ($student) {
            $shortcodes['student_name'] = $student->full_name;
            $shortcodes['admission_no'] = $student->admission_no;
            $shortcodes['class'] = $student->current_class_section?->schoolClass?->name;
        }

        return new self('guardian', $guardian->id, $guardian->name, $guardian->email, $guardian->phone, $shortcodes, $guardian->user_id);
    }

    public static function fromStaff(Staff $staff): self
    {
        return new self(
            type: 'staff',
            id: $staff->id,
            name: $staff->full_name,
            email: $staff->email,
            phone: $staff->phone,
            shortcodes: ['staff_name' => $staff->full_name, 'username' => $staff->user?->email ?? $staff->email],
            userId: $staff->user_id,
        );
    }

    public static function fromUser(Model $user): self
    {
        return new self(
            type: 'user',
            id: $user->getKey(),
            name: (string) $user->name,
            email: $user->email,
            phone: $user->phone ?? null,
            shortcodes: ['username' => $user->email],
            userId: $user->getKey(),
        );
    }

    /** A raw email address or phone number with no backing model. */
    public static function custom(string $address): self
    {
        $isEmail = str_contains($address, '@');

        return new self('custom', null, $address, $isEmail ? $address : null, $isEmail ? null : $address);
    }
}
