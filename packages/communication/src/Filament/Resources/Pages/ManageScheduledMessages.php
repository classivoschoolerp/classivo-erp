<?php

namespace Classivo\Communication\Filament\Resources\Pages;

use Classivo\Communication\Filament\Resources\ScheduledMessageResource;
use Filament\Resources\Pages\ManageRecords;

class ManageScheduledMessages extends ManageRecords
{
    protected static string $resource = ScheduledMessageResource::class;
}
