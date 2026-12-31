<?php

namespace Classivo\Communication\Filament\Resources\Pages;

use Classivo\Communication\Filament\Resources\ManagesRecordsPage;
use Classivo\Communication\Filament\Resources\TaskResource;
use Classivo\Communication\Services\TaskService;
use Filament\Actions\CreateAction;
use Illuminate\Database\Eloquent\Model;

class ManageTasks extends ManagesRecordsPage
{
    protected static string $resource = TaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->using(fn (array $data): Model => app(TaskService::class)->create(TaskResource::guardAssign($data))),
        ];
    }
}
