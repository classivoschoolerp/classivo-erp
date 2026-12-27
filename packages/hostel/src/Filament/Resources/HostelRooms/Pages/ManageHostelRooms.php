<?php

namespace Classivo\Hostel\Filament\Resources\HostelRooms\Pages;

use Classivo\Hostel\Filament\Resources\HostelRooms\HostelRoomResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageHostelRooms extends ManageRecords
{
    protected static string $resource = HostelRoomResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
