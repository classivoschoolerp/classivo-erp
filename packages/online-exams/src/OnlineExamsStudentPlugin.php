<?php

namespace Classivo\OnlineExams;

use Classivo\OnlineExams\Filament\Student\Pages\MyOnlineExams;
use Classivo\OnlineExams\Filament\Student\Pages\TakeOnlineExam;
use Filament\Contracts\Plugin;
use Filament\Panel;

/** Student panel: the exam list and the exam-taking screen. */
class OnlineExamsStudentPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'classivo-online-exams-student';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([
            MyOnlineExams::class,
            TakeOnlineExam::class,
        ]);
    }

    public function boot(Panel $panel): void {}
}
