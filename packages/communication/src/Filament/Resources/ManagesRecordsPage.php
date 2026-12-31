<?php

namespace Classivo\Communication\Filament\Resources;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/** Standard list page: a table with a Create header action (modal form). */
abstract class ManagesRecordsPage extends ManageRecords
{
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
