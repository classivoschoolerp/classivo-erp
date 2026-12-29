<?php

namespace Classivo\OnlineExams\Filament\Resources\QuestionGroups\Pages;

use Classivo\OnlineExams\Filament\Resources\QuestionGroups\QuestionGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListQuestionGroups extends ListRecords
{
    protected static string $resource = QuestionGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
