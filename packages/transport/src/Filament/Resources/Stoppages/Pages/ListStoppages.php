<?php

namespace Classivo\Transport\Filament\Resources\Stoppages\Pages;

use Classivo\Transport\Filament\Resources\Stoppages\StoppageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStoppages extends ListRecords
{
    protected static string $resource = StoppageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
