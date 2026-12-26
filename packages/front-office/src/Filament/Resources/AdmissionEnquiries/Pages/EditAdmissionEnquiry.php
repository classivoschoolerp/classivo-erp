<?php

namespace Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\Pages;

use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\AdmissionEnquiryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAdmissionEnquiry extends EditRecord
{
    protected static string $resource = AdmissionEnquiryResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
