<?php

namespace Classivo\Communication;

use Classivo\Communication\Filament\Teacher\Pages\Homework as TeacherHomework;
use Classivo\Communication\Filament\Teacher\Pages\HomeworkSubmissions as TeacherHomeworkSubmissions;
use Classivo\Communication\Filament\Teacher\Pages\Meetings as TeacherMeetings;
use Classivo\Communication\Filament\Teacher\Pages\MyDiary as TeacherMyDiary;
use Classivo\Communication\Filament\Teacher\Pages\MyFeedback as TeacherMyFeedback;
use Classivo\Communication\Filament\Teacher\Pages\MyTasks as TeacherMyTasks;
use Classivo\Communication\Filament\Teacher\Pages\Notices as TeacherNotices;
use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * Teacher panel plugin: notice board (and send notice to own classes), homework, submissions, diary, my tasks, feedback about me and meeting requests.
 * Register it on the teacher panel:
 *
 *     $panel->plugin(\Classivo\Communication\TeacherPlugin::make())
 */
class TeacherPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'classivo-communication-teacher';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([
            TeacherNotices::class,
            TeacherHomework::class,
            TeacherHomeworkSubmissions::class,
            TeacherMyDiary::class,
            TeacherMyTasks::class,
            TeacherMyFeedback::class,
            TeacherMeetings::class,
        ]);
    }

    public function boot(Panel $panel): void {}
}
