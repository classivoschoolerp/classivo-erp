<?php

namespace Classivo\Communication;

use Classivo\Communication\Filament\Student\Pages\Homework as StudentHomework;
use Classivo\Communication\Filament\Student\Pages\MyDiary as StudentMyDiary;
use Classivo\Communication\Filament\Student\Pages\MyFeedback as StudentMyFeedback;
use Classivo\Communication\Filament\Student\Pages\Notices as StudentNotices;
use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * Student panel plugin: notice board, homework, diary and feedback.
 * Register it on the student panel:
 *
 *     $panel->plugin(\Classivo\Communication\StudentPlugin::make())
 */
class StudentPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'classivo-communication-student';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([
            StudentNotices::class,
            StudentHomework::class,
            StudentMyDiary::class,
            StudentMyFeedback::class,
        ]);
    }

    public function boot(Panel $panel): void {}
}
