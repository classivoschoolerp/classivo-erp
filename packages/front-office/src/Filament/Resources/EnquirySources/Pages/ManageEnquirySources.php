<?php

namespace Classivo\FrontOffice\Filament\Resources\EnquirySources\Pages;

use Classivo\FrontOffice\Filament\Resources\EnquirySources\EnquirySourceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageEnquirySources extends ManageRecords
{
    protected static string $resource = EnquirySourceResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
