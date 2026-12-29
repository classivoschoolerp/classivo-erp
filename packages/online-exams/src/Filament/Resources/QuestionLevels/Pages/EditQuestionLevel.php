<?php

namespace Classivo\OnlineExams\Filament\Resources\QuestionLevels\Pages;

use Classivo\OnlineExams\Filament\Resources\QuestionLevels\QuestionLevelResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditQuestionLevel extends EditRecord
{
    protected static string $resource = QuestionLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
