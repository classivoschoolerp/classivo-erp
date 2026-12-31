<?php

namespace Classivo\Communication\Filament\Guardian\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\DiaryReaderPage;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Filament\Support\Icons\Heroicon;

/** The school diary for the guardian's children, with acknowledgement where the school asked for it. */
class ChildDiary extends DiaryReaderPage
{
    protected static string $navKey = 'guardian_diary';

    protected static string $panelPermission = P::PANEL_GUARDIAN;

    protected static ?string $slug = 'guardian-diary';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 30;

    protected function studentIds(): array
    {
        return Actor::children()->pluck('id')->map(fn ($v): int => (int) $v)->all();
    }
}
