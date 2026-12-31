<?php

namespace Classivo\Communication\Filament\Resources\Pages;

use Classivo\Communication\Filament\Resources\ManagesRecordsPage;
use Classivo\Communication\Filament\Resources\NoticeResource;
use Classivo\Communication\Models\Notice;
use Classivo\Communication\Services\CommunicationService;
use Filament\Actions\CreateAction;

class ManageNotices extends ManagesRecordsPage
{
    protected static string $resource = NoticeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // A notice created already-live is announced straight away.
            CreateAction::make()->after(function (Notice $record): void {
                app(CommunicationService::class)->dispatchNotice($record);
            }),
        ];
    }
}
