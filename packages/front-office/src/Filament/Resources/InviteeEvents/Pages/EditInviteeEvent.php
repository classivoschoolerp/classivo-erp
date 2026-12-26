<?php

namespace Classivo\FrontOffice\Filament\Resources\InviteeEvents\Pages;

use Classivo\FrontOffice\Filament\Resources\InviteeEvents\InviteeEventResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInviteeEvent extends EditRecord
{
    protected static string $resource = InviteeEventResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
