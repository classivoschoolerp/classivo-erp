<?php

namespace Classivo\FrontOffice\Tests\Support;

use Classivo\FrontOffice\FrontOfficePlugin;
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
            ->plugin(FrontOfficePlugin::make());
    }
}
