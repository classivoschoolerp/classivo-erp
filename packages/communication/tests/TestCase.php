<?php

namespace Classivo\Communication\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Classivo\Communication\CommunicationServiceProvider;
use Classivo\Communication\Models\NotificationSetting;
use Classivo\Communication\Support\CommunicationPermissions;
use Classivo\Communication\Tests\Support\StubUser;
use Classivo\Communication\Tests\Support\TestPanelProvider;
use Classivo\Core\CoreServiceProvider;
use Classivo\Core\Models\AcademicSession;
use Classivo\Core\Models\Branch;
use Classivo\Core\Models\ClassSection;
use Classivo\Core\Models\ClassTeacher;
use Classivo\Core\Models\School;
use Classivo\Core\Models\SchoolClass;
use Classivo\Core\Models\Section;
use Classivo\Core\Models\Subject;
use Classivo\Core\Tenancy\CurrentContext;
use Classivo\Hr\Models\Staff;
use Classivo\Students\Models\Guardian;
use Classivo\Students\Models\Student;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\Attributes\WithMigration;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\PermissionServiceProvider;

/**
 * Runs against the REAL Classivo\Students\Models\{Student, Guardian} and
 * Classivo\Hr\Models\Staff (loaded through autoload-dev), not stubs.
 */
#[WithMigration]
abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected School $school;

    protected Branch $branch;

    protected AcademicSession $session;

    protected ClassSection $sectionA;

    protected ClassSection $sectionB;

    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            SchemasServiceProvider::class,
            TablesServiceProvider::class,
            NotificationsServiceProvider::class,
            WidgetsServiceProvider::class,
            FilamentServiceProvider::class,
            PermissionServiceProvider::class,
            CoreServiceProvider::class,
            CommunicationServiceProvider::class,
            TestPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('classivo.user_model', StubUser::class);
        $app['config']->set('auth.providers.users.model', StubUser::class);
        $app['config']->set('mail.default', 'array');
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../students/database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/../../hr/database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/../../timetable/database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('permissions')) {
            (include __DIR__.'/../vendor/spatie/laravel-permission/database/migrations/create_permission_tables.php.stub')->up();
        }

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function ($table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * School, branch, session and two class sections (Grade 1-A, Grade 1-B),
     * pinned on the tenancy context as the web middleware would.
     */
    protected function foundation(): void
    {
        $this->school = School::create(['name' => 'Demo Public School', 'code' => 'DEMO', 'status' => true]);
        $this->branch = Branch::create(['school_id' => $this->school->id, 'name' => 'Main Campus', 'code' => 'MAIN', 'is_default' => true, 'status' => true]);
        $this->session = AcademicSession::create(['school_id' => $this->school->id, 'name' => '2026-2027', 'is_current' => true, 'status' => true]);

        config(['classivo.school_id' => $this->school->id]);
        app(CurrentContext::class)->setSchoolId($this->school->id)->setBranchId($this->branch->id)->setSessionId($this->session->id);

        $this->sectionA = $this->makeSection('Grade 1', 1, 'A');
        $this->sectionB = $this->makeSection('Grade 1', 1, 'B');
    }

    protected function makeSection(string $class, int $order, string $section): ClassSection
    {
        $sec = Section::create(['name' => $section, 'status' => true]);
        $cls = SchoolClass::query()->where('name', $class)->first() ?? SchoolClass::create(['name' => $class, 'numeric_order' => $order, 'status' => true]);
        $cls->syncSections(array_merge($cls->classSections()->pluck('section_id')->all(), [$sec->id]));

        return ClassSection::query()->where('class_id', $cls->id)->where('section_id', $sec->id)->firstOrFail();
    }

    protected function makeSubject(string $name = 'Maths'): Subject
    {
        return Subject::create(['name' => $name, 'code' => strtoupper(substr($name, 0, 3)), 'type' => 'theory', 'status' => true]);
    }

    protected function makeUser(string $name = 'Someone', array $extra = []): StubUser
    {
        static $n = 0;
        $n++;

        return StubUser::create(array_merge(['name' => $name, 'email' => "user{$n}@example.com", 'password' => 'secret'], $extra));
    }

    /** A signed-in user holding exactly the given permissions (none = deny everything). */
    protected function userWith(array $permissions = [], ?StubUser $user = null): StubUser
    {
        $user ??= $this->makeUser();

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $user->givePermissionTo($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($user);

        return $user;
    }

    protected function allPermissions(): array
    {
        return CommunicationPermissions::all();
    }

    protected function makeStudent(ClassSection $section, array $extra = []): Student
    {
        static $n = 0;
        $n++;

        return Student::create(array_merge([
            'admission_no' => 'ADM-'.$n,
            'first_name' => 'Student',
            'last_name' => (string) $n,
            'class_id' => $section->class_id,
            'section_id' => $section->section_id,
            'class_section_id' => $section->id,
            'status' => 'active',
        ], $extra));
    }

    protected function makeGuardian(Student $student, array $extra = []): Guardian
    {
        static $n = 0;
        $n++;

        $guardian = Guardian::create(array_merge(['name' => 'Guardian '.$n, 'relation' => 'father', 'phone' => '90000000'.str_pad((string) $n, 2, '0', STR_PAD_LEFT), 'email' => "guardian{$n}@example.com"], $extra));
        $guardian->students()->attach($student->id, ['is_primary' => true, 'relation' => 'father']);

        return $guardian;
    }

    protected function makeStaff(?StubUser $user = null, array $extra = []): Staff
    {
        static $n = 0;
        $n++;

        return Staff::create(array_merge([
            'employee_id' => 'EMP-'.$n,
            'first_name' => 'Teacher',
            'last_name' => (string) $n,
            'joining_date' => '2025-04-01',
            'status' => 'active',
            'user_id' => $user?->id,
            'email' => "teacher{$n}@example.com",
            'phone' => '80000000'.str_pad((string) $n, 2, '0', STR_PAD_LEFT),
        ], $extra));
    }

    /** Make a teacher: user + staff + class-teacher link to the section. */
    protected function makeTeacher(ClassSection $section): array
    {
        $user = $this->makeUser('Teacher');
        $staff = $this->makeStaff($user);
        ClassTeacher::create(['class_section_id' => $section->id, 'teacher_id' => $user->id, 'is_primary' => true]);

        return [$user, $staff];
    }

    protected function enable(string $event, array $channels, ?array $recipients = null): void
    {
        foreach ($channels as $channel) {
            NotificationSetting::updateOrCreate(
                ['school_id' => $this->school->id, 'event' => $event, 'channel' => $channel],
                ['is_enabled' => true, 'recipients' => $recipients],
            );
        }
    }
}
