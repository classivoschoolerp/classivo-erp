<?php

namespace Classivo\OnlineExams\Filament\Resources\QuestionBanks\Pages;

use Classivo\OnlineExams\Filament\Resources\QuestionBanks\QuestionBankResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListQuestionBanks extends ListRecords
{
    protected static string $resource = QuestionBankResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
