<?php

namespace Classivo\Communication\Tests\Feature;

use Classivo\Communication\Database\Seeders\CommunicationPermissionSeeder;
use Classivo\Communication\Filament\Guardian\Pages as GuardianPages;
use Classivo\Communication\Filament\Pages\FeedbackReports;
use Classivo\Communication\Filament\Pages\HomeworkReport;
use Classivo\Communication\Filament\Pages\MessageInbox;
use Classivo\Communication\Filament\Pages\NotificationSettings;
use Classivo\Communication\Filament\Pages\SendCommunication;
use Classivo\Communication\Filament\Pages\WorkAllocationDashboard;
use Classivo\Communication\Filament\Resources as R;
use Classivo\Communication\Filament\Resources\Pages\ManageNotices;
use Classivo\Communication\Filament\Student\Pages as StudentPages;
use Classivo\Communication\Filament\Teacher\Pages as TeacherPages;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Tests\TestCase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionsTest extends TestCase
{
    /** @return list<class-string> */
    private function resources(): array
    {
        return [
            R\NoticeResource::class, R\EventResource::class, R\EmailTemplateResource::class, R\SmsTemplateResource::class,
            R\ScheduledMessageResource::class, R\CommunicationLogResource::class, R\DiaryResource::class,
            R\HomeworkResource::class, R\HomeworkSubmissionResource::class, R\FeedbackCampaignResource::class,
            R\FeedbackSubmissionResource::class, R\ComplaintResource::class, R\ComplaintTypeResource::class,
            R\ParentTeacherMeetingResource::class, R\TaskResource::class,
        ];
    }

    /** @return list<class-string> */
    private function pages(): array
    {
        return [
            SendCommunication::class, MessageInbox::class, NotificationSettings::class, WorkAllocationDashboard::class,
            HomeworkReport::class, FeedbackReports::class,
            TeacherPages\Notices::class, TeacherPages\Homework::class, TeacherPages\HomeworkSubmissions::class,
            TeacherPages\MyDiary::class, TeacherPages\MyTasks::class, TeacherPages\MyFeedback::class, TeacherPages\Meetings::class,
            StudentPages\Notices::class, StudentPages\Homework::class, StudentPages\MyDiary::class, StudentPages\MyFeedback::class,
            GuardianPages\Notices::class, GuardianPages\ChildHomework::class, GuardianPages\ChildDiary::class,
            GuardianPages\ChildFeedback::class, GuardianPages\Meetings::class,
        ];
    }

    public function test_everything_is_denied_without_permissions(): void
    {
        $this->foundation();
        $this->userWith([]);

        foreach ($this->resources() as $resource) {
            $this->assertFalse($resource::canViewAny(), $resource.' canViewAny');
            $this->assertFalse($resource::canCreate(), $resource.' canCreate');
            $this->assertFalse($resource::canDeleteAny(), $resource.' canDeleteAny');
            $this->assertFalse($resource::canAccess(), $resource.' canAccess');
        }

        foreach ($this->pages() as $page) {
            $this->assertFalse($page::canAccess(), $page.' canAccess');
        }

        Livewire::test(ManageNotices::class)->assertForbidden();
        Livewire::test(TeacherPages\MyTasks::class)->assertForbidden();
        Livewire::test(SendCommunication::class)->assertForbidden();
    }

    public function test_guest_is_denied(): void
    {
        foreach ($this->resources() as $resource) {
            $this->assertFalse($resource::canViewAny(), $resource);
        }

        foreach ($this->pages() as $page) {
            $this->assertFalse($page::canAccess(), $page);
        }
    }

    public function test_view_permission_does_not_grant_write_abilities(): void
    {
        $this->foundation();
        $this->userWith(['communication.notices.view', 'diary.view', 'tasks.view']);

        $this->assertTrue(R\NoticeResource::canViewAny());
        $this->assertFalse(R\NoticeResource::canCreate());
        $this->assertFalse(R\NoticeResource::canDeleteAny());
        $this->assertTrue(R\DiaryResource::canViewAny());
        $this->assertFalse(R\DiaryResource::canCreate());
        $this->assertTrue(R\TaskResource::canViewAny());
        $this->assertFalse(R\TaskResource::canAssign());
        $this->assertFalse(R\EventResource::canViewAny());
    }

    public function test_panel_areas_are_separate_permissions(): void
    {
        $this->foundation();
        $this->userWith([P::PANEL_STUDENT]);

        $this->assertTrue(StudentPages\Homework::canAccess());
        $this->assertFalse(TeacherPages\Homework::canAccess());
        $this->assertFalse(GuardianPages\Meetings::canAccess());
    }

    public function test_the_admin_log_resource_needs_its_own_permission(): void
    {
        $this->foundation();
        $this->userWith(['communication.notices.view']);

        $this->assertFalse(R\CommunicationLogResource::canViewAny());

        $this->userWith([P::LOGS_VIEW]);
        $this->assertTrue(R\CommunicationLogResource::canViewAny());
        $this->assertFalse(R\CommunicationLogResource::canDeleteAny());
    }

    public function test_seeder_creates_every_permission_and_grants_only_the_listed_roles(): void
    {
        $this->foundation();

        Role::findOrCreate('Super Admin', 'web');
        Role::findOrCreate('Clerk', 'web');
        config(['classivo-communication.grant_to_roles' => ['Super Admin']]);

        $this->seed(CommunicationPermissionSeeder::class);

        $this->assertSame(count(P::all()), Permission::query()->whereIn('name', P::all())->count());
        $this->assertTrue(Role::findByName('Super Admin')->hasPermissionTo('diary.publish'));
        $this->assertCount(0, Role::findByName('Clerk')->permissions);
    }

    public function test_direct_urls_are_forbidden_without_permissions(): void
    {
        $this->foundation();
        $this->userWith([]);

        foreach ($this->resources() as $resource) {
            $this->get($resource::getUrl('index'))->assertForbidden();
        }

        foreach ($this->pages() as $page) {
            $this->get($page::getUrl())->assertForbidden();
        }
    }

    public function test_direct_url_opens_with_the_view_permission(): void
    {
        $this->foundation();
        $this->userWith(['communication.notices.view']);

        $this->get(R\NoticeResource::getUrl('index'))->assertOk();
        $this->get(R\EventResource::getUrl('index'))->assertForbidden();
    }

    public function test_permission_names_are_unique(): void
    {
        $this->assertSame(P::all(), array_values(array_unique(P::all())));
        $this->assertContains('feedback.campaigns.view', P::all());
        $this->assertContains('communication.panel.guardian', P::all());
    }
}
