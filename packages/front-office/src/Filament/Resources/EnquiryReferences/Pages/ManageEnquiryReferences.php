<?php

namespace Classivo\FrontOffice\Filament\Resources\EnquiryReferences\Pages;

use Classivo\FrontOffice\Filament\Resources\EnquiryReferences\EnquiryReferenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageEnquiryReferences extends ManageRecords
{
    protected static string $resource = EnquiryReferenceResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
