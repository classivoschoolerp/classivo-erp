<?php

namespace Classivo\FrontOffice\Filament\Resources\PostalRecords\Pages;

use Classivo\FrontOffice\Filament\Resources\PostalRecords\PostalReceiveResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePostalReceives extends ManageRecords
{
    protected static string $resource = PostalReceiveResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
