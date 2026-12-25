<?php

namespace Classivo\Transport\Filament\Resources\Stoppages\Pages;

use Classivo\Transport\Filament\Resources\Stoppages\StoppageResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStoppage extends EditRecord
{
    protected static string $resource = StoppageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
