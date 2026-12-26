<?php

namespace Classivo\FrontOffice\Filament\Resources\InviteeEvents\Pages;

use Classivo\FrontOffice\Filament\Resources\InviteeEvents\InviteeEventResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInviteeEvents extends ListRecords
{
    protected static string $resource = InviteeEventResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
