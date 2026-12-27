<?php

namespace Classivo\Hostel\Tests\Support;

use Classivo\Hostel\HostelPlugin;
use Filament\Panel;
use Filament\PanelProvider;

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->plugin(HostelPlugin::make());
    }
}
