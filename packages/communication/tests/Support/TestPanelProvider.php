<?php

namespace Classivo\Communication\Tests\Support;

use Classivo\Communication\CommunicationPlugin;
use Classivo\Communication\GuardianPlugin;
use Classivo\Communication\StudentPlugin;
use Classivo\Communication\TeacherPlugin;
use Filament\Panel;
use Filament\PanelProvider;

/** One panel carrying every plugin, so the suite can reach every page. Slugs are unique per area. */
class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->plugins([CommunicationPlugin::make(), TeacherPlugin::make(), StudentPlugin::make(), GuardianPlugin::make()]);
    }
}
