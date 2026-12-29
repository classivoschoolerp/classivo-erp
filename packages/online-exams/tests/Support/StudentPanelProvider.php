<?php

namespace Classivo\OnlineExams\Tests\Support;

use Classivo\OnlineExams\OnlineExamsStudentPlugin;
use Filament\Panel;
use Filament\PanelProvider;

class StudentPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->id('student')->path('student')->plugin(OnlineExamsStudentPlugin::make());
    }
}
