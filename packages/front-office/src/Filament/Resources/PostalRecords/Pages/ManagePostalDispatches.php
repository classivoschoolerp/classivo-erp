<?php

namespace Classivo\FrontOffice\Filament\Resources\PostalRecords\Pages;

use Classivo\FrontOffice\Filament\Resources\PostalRecords\PostalDispatchResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePostalDispatches extends ManageRecords
{
    protected static string $resource = PostalDispatchResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
