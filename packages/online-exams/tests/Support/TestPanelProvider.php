<?php

namespace Classivo\OnlineExams\Tests\Support;

use Classivo\OnlineExams\OnlineExamsPlugin;
use Filament\Panel;
use Filament\PanelProvider;

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('admin')->path('admin')->plugin(OnlineExamsPlugin::make());
    }
}
