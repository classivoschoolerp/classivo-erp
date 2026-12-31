<?php

namespace Classivo\Communication;

use Classivo\Communication\Filament\Guardian\Pages\ChildDiary as GuardianChildDiary;
use Classivo\Communication\Filament\Guardian\Pages\ChildFeedback as GuardianChildFeedback;
use Classivo\Communication\Filament\Guardian\Pages\ChildHomework as GuardianChildHomework;
use Classivo\Communication\Filament\Guardian\Pages\Meetings as GuardianMeetings;
use Classivo\Communication\Filament\Guardian\Pages\Notices as GuardianNotices;
use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * Guardian panel plugin: notice board, children's homework, diary, feedback and meeting requests.
 * Register it on the guardian panel:
 *
 *     $panel->plugin(\Classivo\Communication\GuardianPlugin::make())
 */
class GuardianPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'classivo-communication-guardian';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([
            GuardianNotices::class,
            GuardianChildHomework::class,
            GuardianChildDiary::class,
            GuardianChildFeedback::class,
            GuardianMeetings::class,
        ]);
    }

    public function boot(Panel $panel): void {}
}
