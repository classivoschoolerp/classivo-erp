<?php

namespace Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\Pages;

use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\AdmissionEnquiryResource;
use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\Widgets\AdmissionEnquiryStats;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAdmissionEnquiries extends ListRecords
{
    protected static string $resource = AdmissionEnquiryResource::class;

    protected function getHeaderWidgets(): array
    {
        return [AdmissionEnquiryStats::class];
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
