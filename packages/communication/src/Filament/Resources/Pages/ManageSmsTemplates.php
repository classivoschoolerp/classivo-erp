<?php

namespace Classivo\Communication\Filament\Resources\Pages;

use Classivo\Communication\Filament\Resources\ManagesRecordsPage;
use Classivo\Communication\Filament\Resources\SmsTemplateResource;

class ManageSmsTemplates extends ManagesRecordsPage
{
    protected static string $resource = SmsTemplateResource::class;
}
