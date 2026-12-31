<?php

namespace Classivo\Communication\Filament\Student\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\FeedbackPortalPage;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Filament\Support\Icons\Heroicon;

/** Students give feedback about a teacher, their class or the school, and answer open surveys. */
class MyFeedback extends FeedbackPortalPage
{
    protected static string $navKey = 'student_feedback';

    protected static string $panelPermission = P::PANEL_STUDENT;

    protected static ?string $slug = 'student-feedback';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 40;

    protected function submitterType(): string
    {
        return 'student';
    }

    protected function submitterId(): ?int
    {
        return Actor::student()?->id;
    }

    protected function sectionIds(): array
    {
        return Actor::studentSectionIds(Actor::student());
    }

    protected function campaignAudiences(): array
    {
        return ['students'];
    }
}
