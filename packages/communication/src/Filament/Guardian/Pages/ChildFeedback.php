<?php

namespace Classivo\Communication\Filament\Guardian\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\FeedbackPortalPage;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Filament\Support\Icons\Heroicon;

/** Parents give feedback about a teacher, their child's class or the school, and answer open surveys. */
class ChildFeedback extends FeedbackPortalPage
{
    protected static string $navKey = 'guardian_feedback';

    protected static string $panelPermission = P::PANEL_GUARDIAN;

    protected static ?string $slug = 'guardian-feedback';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 40;

    protected function submitterType(): string
    {
        return 'parent';
    }

    protected function submitterId(): ?int
    {
        return Actor::guardian()?->id;
    }

    protected function sectionIds(): array
    {
        return Actor::children()->pluck('class_section_id')->filter()->map(fn ($v): int => (int) $v)->unique()->values()->all();
    }

    protected function campaignAudiences(): array
    {
        return ['parents'];
    }
}
