<?php

namespace Classivo\Communication\Filament\Resources\Pages;

use Classivo\Communication\Filament\Resources\CommunicationLogResource;
use Filament\Resources\Pages\ManageRecords;

class ManageCommunicationLogs extends ManageRecords
{
    protected static string $resource = CommunicationLogResource::class;
}
