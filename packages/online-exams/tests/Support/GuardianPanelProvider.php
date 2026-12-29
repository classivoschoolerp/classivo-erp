<?php

namespace Classivo\OnlineExams\Tests\Support;

use Classivo\OnlineExams\OnlineExamsGuardianPlugin;
use Filament\Panel;
use Filament\PanelProvider;

class GuardianPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->id('guardian')->path('guardian')->plugin(OnlineExamsGuardianPlugin::make());
    }
}
