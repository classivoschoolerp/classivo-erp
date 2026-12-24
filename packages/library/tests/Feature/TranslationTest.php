<?php

namespace Classivo\Library\Tests\Feature;

use Classivo\Library\Exceptions\LibraryException;
use Classivo\Library\Services\LibraryService;
use Classivo\Library\Tests\TestCase;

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
        $en = $this->flatten(include __DIR__.'/../../lang/en/library.php');
        $hi = $this->flatten(include __DIR__.'/../../lang/hi/library.php');

        $this->assertSame([], array_diff_key($en, $hi));
        $this->assertSame([], array_diff_key($hi, $en));

        foreach ($en as $key => $text) {
            preg_match_all('/:\w+/', $text, $a);
            preg_match_all('/:\w+/', $hi[$key], $b);
            $this->assertEqualsCanonicalizing($a[0], $b[0], "Placeholders differ for {$key}");
        }
    }

    public function test_service_errors_follow_the_locale(): void
    {
        $this->foundation();
        $book = $this->makeBook(['quantity' => 1, 'available_qty' => 0, 'title' => 'Sample']);

        app()->setLocale('hi');

        try {
            app(LibraryService::class)->issue($book, $this->makeMember());
            $this->fail('Expected exception');
        } catch (LibraryException $e) {
            $this->assertStringContainsString('उपलब्ध नहीं', $e->getMessage());
            $this->assertStringContainsString('Sample', $e->getMessage());
        }

        $this->assertSame('पुस्तकालय', __('classivo-library::library.nav_group'));
    }
}
