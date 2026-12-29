<?php

namespace Classivo\OnlineExams\Filament\Resources\OnlineExams\Pages;

use Classivo\OnlineExams\Filament\Resources\OnlineExams\OnlineExamResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOnlineExams extends ListRecords
{
    protected static string $resource = OnlineExamResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
