<?php

namespace Classivo\Communication\Filament\Student\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\DiaryReaderPage;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Filament\Support\Icons\Heroicon;

/** The school diary as a student sees it: published entries for their class and for them personally. */
class MyDiary extends DiaryReaderPage
{
    protected static string $navKey = 'student_diary';

    protected static string $panelPermission = P::PANEL_STUDENT;

    protected static ?string $slug = 'student-diary';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 30;

    protected function studentIds(): array
    {
        $student = Actor::student();

        return $student ? [(int) $student->id] : [];
    }
}
