<?php

namespace Classivo\OnlineExams\Filament\Resources\QuestionLevels\Pages;

use Classivo\OnlineExams\Filament\Resources\QuestionLevels\QuestionLevelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListQuestionLevels extends ListRecords
{
    protected static string $resource = QuestionLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
