<?php

namespace Classivo\Hostel\Filament\Resources\HostelAllocations\Pages;

use Classivo\Hostel\Filament\Resources\HostelAllocations\HostelAllocationResource;
use Classivo\Hostel\Support\HostelPermissions;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;

class ManageHostelAllocations extends ManageRecords
{
    protected static string $resource = HostelAllocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('allocate')
                ->label(__('classivo-hostel::hostel.actions.allocate'))
                ->visible(fn () => HostelPermissions::can(HostelPermissions::ALLOCATE) && HostelPermissions::can('hostel.allocations.create'))
                ->schema(HostelAllocationResource::allocateForm())
                ->action(function (array $data): void {
                    abort_unless(HostelPermissions::can('hostel.allocations.create'), 403);
                    HostelAllocationResource::allocate($data);
                }),
        ];
    }
}
