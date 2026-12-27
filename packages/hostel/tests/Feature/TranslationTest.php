<?php

namespace Classivo\Hostel\Tests\Feature;

use Classivo\Hostel\Exceptions\RoomCapacityExceededException;
use Classivo\Hostel\Services\HostelAllocationService;
use Classivo\Hostel\Support\Hostel;
use Classivo\Hostel\Tests\TestCase;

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
        $en = $this->flatten(include __DIR__.'/../../lang/en/hostel.php');
        $hi = $this->flatten(include __DIR__.'/../../lang/hi/hostel.php');

        $this->assertSame([], array_diff_key($en, $hi));
        $this->assertSame([], array_diff_key($hi, $en));

        foreach ($en as $key => $text) {
            preg_match_all('/:\w+/', $text, $a);
            preg_match_all('/:\w+/', $hi[$key], $b);
            $this->assertEqualsCanonicalizing($a[0], $b[0], "Placeholders differ for {$key}");
        }
    }

    public function test_service_errors_and_labels_follow_the_locale(): void
    {
        $this->foundation();
        $room = $this->makeRoom(1, ['room_no' => 'A-1']);
        $service = app(HostelAllocationService::class);
        $service->allocate($this->makeStudent(), ['room_id' => $room->id]);

        app()->setLocale('hi');

        try {
            $service->allocate($this->makeStudent(), ['room_id' => $room->id]);
            $this->fail('Expected exception');
        } catch (RoomCapacityExceededException $e) {
            $this->assertStringContainsString('भरा हुआ', $e->getMessage());
            $this->assertStringContainsString('A-1', $e->getMessage());
        }

        $this->assertSame('छात्रावास', __('classivo-hostel::hostel.nav_group'));
        $this->assertSame('लड़कियाँ', Hostel::label('hostel_type', 'girls'));
    }
}
