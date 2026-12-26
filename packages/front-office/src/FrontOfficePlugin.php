<?php

namespace Classivo\FrontOffice;

use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\AdmissionEnquiryResource;
use Classivo\FrontOffice\Filament\Resources\ContactEnquiries\ContactEnquiryResource;
use Classivo\FrontOffice\Filament\Resources\EnquiryReferences\EnquiryReferenceResource;
use Classivo\FrontOffice\Filament\Resources\EnquirySources\EnquirySourceResource;
use Classivo\FrontOffice\Filament\Resources\GatePasses\GatePassResource;
use Classivo\FrontOffice\Filament\Resources\InviteeEvents\InviteeEventResource;
use Classivo\FrontOffice\Filament\Resources\OnlineAdmissions\OnlineAdmissionResource;
use Classivo\FrontOffice\Filament\Resources\PhoneCallLogs\PhoneCallLogResource;
use Classivo\FrontOffice\Filament\Resources\PostalRecords\PostalDispatchResource;
use Classivo\FrontOffice\Filament\Resources\PostalRecords\PostalReceiveResource;
use Classivo\FrontOffice\Filament\Resources\Visitors\VisitorResource;
use Classivo\FrontOffice\Filament\Resources\VisitPurposes\VisitPurposeResource;
use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * Registers the front office resources on a Filament panel:
 *
 *     ->plugin(\Classivo\FrontOffice\FrontOfficePlugin::make())
 */
class FrontOfficePlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'classivo-front-office';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            AdmissionEnquiryResource::class,
            EnquirySourceResource::class,
            EnquiryReferenceResource::class,
            VisitPurposeResource::class,
            VisitorResource::class,
            GatePassResource::class,
            PhoneCallLogResource::class,
            PostalDispatchResource::class,
            PostalReceiveResource::class,
            InviteeEventResource::class,
            OnlineAdmissionResource::class,
            ContactEnquiryResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
