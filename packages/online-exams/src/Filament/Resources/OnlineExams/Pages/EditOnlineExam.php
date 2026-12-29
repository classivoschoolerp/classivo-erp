<?php

namespace Classivo\OnlineExams\Filament\Resources\OnlineExams\Pages;

use Classivo\OnlineExams\Filament\Resources\OnlineExams\OnlineExamResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOnlineExam extends EditRecord
{
    protected static string $resource = OnlineExamResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
