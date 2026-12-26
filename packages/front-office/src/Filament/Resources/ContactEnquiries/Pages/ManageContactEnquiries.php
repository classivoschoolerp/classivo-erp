<?php

namespace Classivo\FrontOffice\Filament\Resources\ContactEnquiries\Pages;

use Classivo\FrontOffice\Filament\Resources\ContactEnquiries\ContactEnquiryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageContactEnquiries extends ManageRecords
{
    protected static string $resource = ContactEnquiryResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
