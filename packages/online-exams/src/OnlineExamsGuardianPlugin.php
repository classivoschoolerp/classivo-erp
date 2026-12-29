<?php

namespace Classivo\OnlineExams;

use Classivo\OnlineExams\Filament\Guardian\Pages\ChildOnlineExamResults;
use Filament\Contracts\Plugin;
use Filament\Panel;

/** Parent / guardian panel: read-only published online exam results of their children. */
class OnlineExamsGuardianPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'classivo-online-exams-guardian';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([ChildOnlineExamResults::class]);
    }

    public function boot(Panel $panel): void {}
}
