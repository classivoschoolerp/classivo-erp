<?php

namespace Classivo\Communication\Filament\Concerns;

use Classivo\Communication\Support\CommunicationPermissions;
use Classivo\Communication\Support\Lang;
use Filament\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

/**
 * Base for the teacher / student / guardian panel pages: a table page gated by
 * ONE panel permission (communication.panel.teacher|student|guardian) and scoped
 * to the signed-in person's own records. Subclasses set `$navKey` and
 * `$panelPermission` and implement table().
 */
abstract class SelfServicePage extends Page implements HasTable
{
    use HasCommunicationNavigation, InteractsWithTable;

    protected static string $navKey;

    protected static ?string $navGroup = 'self';

    /** The permission that unlocks this panel area. */
    protected static string $panelPermission;

    protected string $view = 'classivo-communication::pages.self-service';

    public function getTitle(): string
    {
        return Lang::t('nav.'.static::$navKey);
    }

    public static function canAccess(): bool
    {
        return CommunicationPermissions::can(static::$panelPermission);
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    abstract public function table(Table $table): Table;
}
