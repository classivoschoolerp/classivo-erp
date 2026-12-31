<?php

namespace Classivo\Communication\Filament\Student\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\NoticeBoardPage;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Filament\Support\Icons\Heroicon;

/** Notice board for students: live notices addressed to students and to their class section. */
class Notices extends NoticeBoardPage
{
    protected static string $navKey = 'student_notices';

    protected static string $panelPermission = P::PANEL_STUDENT;

    protected static ?string $slug = 'student-notices';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 10;

    protected function audienceRoles(): array
    {
        return ['Student'];
    }

    protected function sectionIds(): array
    {
        return Actor::studentSectionIds(Actor::student());
    }
}
