<?php

namespace Classivo\FrontOffice\Filament\Resources\GatePasses\Pages;

use Classivo\FrontOffice\Filament\Resources\GatePasses\GatePassResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageGatePasses extends ManageRecords
{
    protected static string $resource = GatePassResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
