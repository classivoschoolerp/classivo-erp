<?php

namespace Classivo\OnlineExams\Tests\Feature;

use Classivo\OnlineExams\OnlineExamsGuardianPlugin;
use Classivo\OnlineExams\OnlineExamsPlugin;
use Classivo\OnlineExams\OnlineExamsStudentPlugin;
use Classivo\OnlineExams\Support\L;
use Classivo\OnlineExams\Tests\TestCase;
use Filament\Panel;
use Illuminate\Support\Arr;

class PluginTest extends TestCase
{
    public function test_plugins_register_classes_that_autoload(): void
    {
        $admin = Panel::make()->id('a')->plugin(new OnlineExamsPlugin);
        $student = Panel::make()->id('s')->plugin(new OnlineExamsStudentPlugin);

        $this->assertCount(4, $admin->getResources());
        $this->assertCount(1, $admin->getPages());
        $this->assertCount(2, $student->getPages());
        $guardian = Panel::make()->id('g')->plugin(new OnlineExamsGuardianPlugin);
        $this->assertCount(1, $guardian->getPages());

        foreach ([...$admin->getResources(), ...$admin->getPages(), ...$student->getPages(), ...$guardian->getPages()] as $class) {
            $this->assertTrue(class_exists($class), "{$class} must autoload");
        }
    }

    public function test_english_and_hindi_files_have_the_same_keys(): void
    {
        $en = require __DIR__.'/../../lang/en/online-exams.php';
        $hi = require __DIR__.'/../../lang/hi/online-exams.php';

        $this->assertSame(array_keys(Arr::dot($en)), array_keys(Arr::dot($hi)));
        $this->assertNotSame($en['nav_group'], $hi['nav_group']);
    }

    public function test_hindi_labels_resolve(): void
    {
        app()->setLocale('hi');

        $this->assertSame('ऑनलाइन परीक्षा', __('classivo-online-exams::online-exams.nav_group'));
        $this->assertSame('प्रश्न बैंक', L::t('nav_question_bank'));
    }

    public function test_every_translation_key_used_in_code_exists(): void
    {
        $en = Arr::dot(require __DIR__.'/../../lang/en/online-exams.php');
        $root = dirname(__DIR__, 2);
        $missing = [];

        foreach (['src', 'resources'] as $dir) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("{$root}/{$dir}"));
            foreach ($files as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                preg_match_all("/(?:L::t\\(|\\\$t\\()'([a-z_.]+)'/", file_get_contents($file->getPathname()), $m);
                foreach ($m[1] as $key) {
                    if (! isset($en[$key]) && ! str_ends_with($key, '.')) {
                        $missing[] = $key;
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)));
    }
}
