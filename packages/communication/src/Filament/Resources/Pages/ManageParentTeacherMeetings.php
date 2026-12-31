<?php

namespace Classivo\Communication\Filament\Resources\Pages;

use Classivo\Communication\Filament\Resources\ManagesRecordsPage;
use Classivo\Communication\Filament\Resources\ParentTeacherMeetingResource;
use Filament\Actions\CreateAction;

class ManageParentTeacherMeetings extends ManagesRecordsPage
{
    protected static string $resource = ParentTeacherMeetingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->mutateDataUsing(fn (array $data): array => $data + ['requested_by' => auth()->id()]),
        ];
    }
}
