<?php

namespace Classivo\FrontOffice\Filament\Resources\OnlineAdmissions\Pages;

use Classivo\FrontOffice\Filament\Resources\OnlineAdmissions\OnlineAdmissionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageOnlineAdmissions extends ManageRecords
{
    protected static string $resource = OnlineAdmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
