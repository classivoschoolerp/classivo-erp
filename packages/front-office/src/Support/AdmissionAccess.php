<?php

namespace Classivo\FrontOffice\Support;

use Classivo\FrontOffice\Models\OnlineAdmission;

/**
 * Which online applications the current browser session has proved it holds:
 * the one it just submitted, or one it looked up with the application number
 * plus the applicant's date of birth or mobile number. Used by the public status
 * page and by the optional online application-fee payment.
 */
final class AdmissionAccess
{
    public const SESSION_KEY = 'classivo_front_office.admission_access';

    public static function grant(OnlineAdmission $application): void
    {
        if (! app()->bound('session')) {
            return;
        }

        $ids = (array) session()->get(self::SESSION_KEY, []);
        $ids[] = (int) $application->getKey();

        session()->put(self::SESSION_KEY, array_values(array_unique(array_slice($ids, -10))));
    }

    public static function allows(OnlineAdmission $application): bool
    {
        if (! app()->bound('session')) {
            return false;
        }

        return in_array((int) $application->getKey(), (array) session()->get(self::SESSION_KEY, []), true);
    }

    /** True when $verifier matches the applicant's date of birth or one of the mobile numbers on file. */
    public static function verifies(OnlineAdmission $application, ?string $verifier): bool
    {
        $verifier = trim((string) $verifier);

        if ($verifier === '') {
            return false;
        }

        $dob = $application->date_of_birth;
        if ($dob !== null) {
            $dob = $dob instanceof \DateTimeInterface ? $dob->format('Y-m-d') : substr((string) $dob, 0, 10);
            if (hash_equals($dob, $verifier)) {
                return true;
            }
        }

        $digits = self::lastTenDigits($verifier);
        if ($digits === null) {
            return false;
        }

        foreach ([$application->phone, $application->guardian_phone] as $phone) {
            $known = self::lastTenDigits((string) $phone);
            if ($known !== null && hash_equals($known, $digits)) {
                return true;
            }
        }

        return false;
    }

    private static function lastTenDigits(string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        return strlen($digits) >= 7 ? substr($digits, -10) : null;
    }
}
