<?php

namespace Classivo\FrontOffice\Tests\Feature;

use Classivo\FrontOffice\Database\Seeders\FrontOfficePermissionSeeder;
use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\AdmissionEnquiryResource;
use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\Pages\ListAdmissionEnquiries;
use Classivo\FrontOffice\Filament\Resources\ContactEnquiries\ContactEnquiryResource;
use Classivo\FrontOffice\Filament\Resources\EnquiryReferences\EnquiryReferenceResource;
use Classivo\FrontOffice\Filament\Resources\EnquirySources\EnquirySourceResource;
use Classivo\FrontOffice\Filament\Resources\GatePasses\GatePassResource;
use Classivo\FrontOffice\Filament\Resources\GatePasses\Pages\ManageGatePasses;
use Classivo\FrontOffice\Filament\Resources\InviteeEvents\InviteeEventResource;
use Classivo\FrontOffice\Filament\Resources\OnlineAdmissions\OnlineAdmissionResource;
use Classivo\FrontOffice\Filament\Resources\OnlineAdmissions\Pages\ManageOnlineAdmissions;
use Classivo\FrontOffice\Filament\Resources\PhoneCallLogs\PhoneCallLogResource;
use Classivo\FrontOffice\Filament\Resources\PostalRecords\PostalDispatchResource;
use Classivo\FrontOffice\Filament\Resources\PostalRecords\PostalReceiveResource;
use Classivo\FrontOffice\Filament\Resources\Visitors\VisitorResource;
use Classivo\FrontOffice\Filament\Resources\VisitPurposes\VisitPurposeResource;
use Classivo\FrontOffice\Models\GatePass;
use Classivo\FrontOffice\Models\OnlineAdmission;
use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Classivo\FrontOffice\Tests\TestCase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

class PermissionsTest extends TestCase
{
    private const RESOURCES = [
        AdmissionEnquiryResource::class, EnquirySourceResource::class, EnquiryReferenceResource::class,
        VisitPurposeResource::class, VisitorResource::class, GatePassResource::class, PhoneCallLogResource::class,
        PostalDispatchResource::class, PostalReceiveResource::class, InviteeEventResource::class,
        OnlineAdmissionResource::class, ContactEnquiryResource::class,
    ];

    public function test_a_user_without_permissions_is_denied_everything(): void
    {
        $this->foundation();
        $this->userWith([]);

        foreach (self::RESOURCES as $resource) {
            $this->assertFalse($resource::canViewAny(), $resource.' viewAny');
            $this->assertFalse($resource::canCreate(), $resource.' create');
        }

        Livewire::test(ListAdmissionEnquiries::class)->assertForbidden();
    }

    public function test_view_permission_alone_does_not_grant_create_edit_or_delete(): void
    {
        $this->foundation();
        $this->userWith(['front_office.visitors.view']);

        $this->assertTrue(VisitorResource::canViewAny());
        $this->assertFalse(VisitorResource::canCreate());
        $this->assertFalse(VisitorResource::canDeleteAny());
    }

    public function test_every_permission_name_is_unique_and_namespaced(): void
    {
        $all = FrontOfficePermissions::all();

        $this->assertSame($all, array_values(array_unique($all)));
        $this->assertContainsOnly('string', $all);
        foreach ($all as $name) {
            $this->assertStringStartsWith('front_office.', $name);
        }
    }

    public function test_row_actions_are_hidden_and_blocked_without_their_permission(): void
    {
        $this->foundation();
        $this->userWith(['front_office.gate_passes.view', 'front_office.online_admissions.view']);

        $pass = GatePass::create(['student_id' => $this->makeStudent()->id, 'date' => now()->toDateString()]);
        Livewire::test(ManageGatePasses::class)->assertTableActionHidden('generate', $pass);
        $this->assertSame('pending', $pass->fresh()->status);

        $application = OnlineAdmission::create(['first_name' => 'Asha', 'application_fee' => 50]);
        Livewire::test(ManageOnlineAdmissions::class)
            ->assertTableActionHidden('review', $application)
            ->assertTableActionHidden('mark_paid', $application)
            ->assertTableActionHidden('convert', $application);
    }

    public function test_seeder_creates_permissions_and_grants_roles(): void
    {
        config(['classivo-front-office.grant_to_roles' => ['registrar']]);
        Role::create(['name' => 'registrar', 'guard_name' => 'web']);

        (new FrontOfficePermissionSeeder)->run();

        $role = Role::findByName('registrar');
        $this->assertTrue($role->hasPermissionTo('front_office.visitors.check_out'));
        $this->assertCount(count(FrontOfficePermissions::all()), $role->permissions);
    }
}
