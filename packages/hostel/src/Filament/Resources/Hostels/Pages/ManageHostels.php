<?php

namespace Classivo\Hostel\Filament\Resources\Hostels\Pages;

use Classivo\Hostel\Filament\Resources\Hostels\HostelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageHostels extends ManageRecords
{
    protected static string $resource = HostelResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
