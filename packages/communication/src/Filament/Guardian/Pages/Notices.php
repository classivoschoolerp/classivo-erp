<?php

namespace Classivo\Communication\Filament\Guardian\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\NoticeBoardPage;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Filament\Support\Icons\Heroicon;

/** Notice board for parents: live notices addressed to parents and to their children's class sections. */
class Notices extends NoticeBoardPage
{
    protected static string $navKey = 'guardian_notices';

    protected static string $panelPermission = P::PANEL_GUARDIAN;

    protected static ?string $slug = 'guardian-notices';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 10;

    protected function audienceRoles(): array
    {
        return ['Parent / Guardian'];
    }

    protected function sectionIds(): array
    {
        return Actor::children()->pluck('class_section_id')->filter()->map(fn ($v): int => (int) $v)->unique()->values()->all();
    }
}
