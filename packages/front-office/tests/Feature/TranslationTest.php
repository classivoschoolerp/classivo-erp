<?php

namespace Classivo\FrontOffice\Tests\Feature;

use Classivo\FrontOffice\Database\Seeders\FrontOfficeSeeder;
use Classivo\FrontOffice\Exceptions\FrontOfficeException;
use Classivo\FrontOffice\Models\AdmissionEnquiry;
use Classivo\FrontOffice\Models\Invitee;
use Classivo\FrontOffice\Support\FrontOffice;
use Classivo\FrontOffice\Tests\TestCase;

class TranslationTest extends TestCase
{
    private function flatten(array $a, string $p = ''): array
    {
        $o = [];
        foreach ($a as $k => $v) {
            is_array($v) ? $o += $this->flatten($v, $p.$k.'.') : $o[$p.$k] = $v;
        }

        return $o;
    }

    public function test_hindi_covers_every_english_key_with_the_same_placeholders(): void
    {
        $en = $this->flatten(include __DIR__.'/../../lang/en/front-office.php');
        $hi = $this->flatten(include __DIR__.'/../../lang/hi/front-office.php');

        $this->assertSame([], array_diff_key($en, $hi));
        $this->assertSame([], array_diff_key($hi, $en));

        foreach ($en as $key => $text) {
            preg_match_all('/:\w+/', $text, $a);
            preg_match_all('/:\w+/', $hi[$key], $b);
            $this->assertEqualsCanonicalizing($a[0], $b[0], "Placeholders differ for {$key}");
        }
    }

    public function test_model_option_keys_all_have_labels(): void
    {
        $this->assertSame(array_keys(FrontOffice::options('enquiry_status')), AdmissionEnquiry::STATUSES);
        $this->assertSame(array_keys(FrontOffice::options('rsvp')), Invitee::RSVP_STATUSES);
        $this->assertSame(array_keys(FrontOffice::options('invitee_category')), Invitee::CATEGORIES);
    }

    public function test_labels_and_errors_follow_the_locale(): void
    {
        app()->setLocale('hi');

        $this->assertSame('फ्रंट ऑफिस', __('classivo-front-office::front-office.nav_group'));
        $this->assertSame('सफल', FrontOffice::label('enquiry_status', 'won'));
        $this->assertStringContainsString('कक्षा', FrontOfficeException::noClass()->getMessage());
    }

    public function test_hindi_public_admission_page(): void
    {
        $this->foundation();
        app()->setLocale('hi');

        $this->get('/admission')->assertOk()->assertSee('ऑनलाइन प्रवेश');
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->foundation();

        (new FrontOfficeSeeder)->run();
        (new FrontOfficeSeeder)->run();

        $this->assertSame(1, AdmissionEnquiry::count());
        $this->assertSame(2, Invitee::count());
    }
}
