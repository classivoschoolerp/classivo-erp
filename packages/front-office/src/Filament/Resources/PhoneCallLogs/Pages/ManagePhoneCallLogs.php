<?php

namespace Classivo\FrontOffice\Filament\Resources\PhoneCallLogs\Pages;

use Classivo\FrontOffice\Filament\Resources\PhoneCallLogs\PhoneCallLogResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePhoneCallLogs extends ManageRecords
{
    protected static string $resource = PhoneCallLogResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
