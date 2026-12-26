<?php

namespace Classivo\FrontOffice\Filament\Resources\VisitPurposes\Pages;

use Classivo\FrontOffice\Filament\Resources\VisitPurposes\VisitPurposeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageVisitPurposes extends ManageRecords
{
    protected static string $resource = VisitPurposeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
