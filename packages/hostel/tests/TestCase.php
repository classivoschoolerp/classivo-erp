<?php

namespace Classivo\Hostel\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Classivo\Core\CoreServiceProvider;
use Classivo\Core\Models\AcademicSession;
use Classivo\Core\Models\Branch;
use Classivo\Core\Models\School;
use Classivo\Core\Tenancy\CurrentContext;
use Classivo\Hostel\HostelServiceProvider;
use Classivo\Hostel\Models\Hostel;
use Classivo\Hostel\Models\HostelRoom;
use Classivo\Hostel\Tests\Support\StubUser;
use Classivo\Hostel\Tests\Support\TestPanelProvider;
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

/** Runs against the real Classivo\Students\Models\Student (the config default). */
#[WithMigration]
abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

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
            HostelServiceProvider::class,
            TestPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('classivo.user_model', StubUser::class);
        $app['config']->set('auth.providers.users.model', StubUser::class);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../students/database/migrations');
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('permissions')) {
            (include __DIR__.'/../vendor/spatie/laravel-permission/database/migrations/create_permission_tables.php.stub')->up();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** School, branch, session and a class pinned on the tenancy context, as the web middleware would. */
    protected function foundation(): array
    {
        $school = School::create(['name' => 'Demo Public School', 'code' => 'DEMO', 'status' => true]);
        $branch = Branch::create(['school_id' => $school->id, 'name' => 'Main Campus', 'code' => 'MAIN', 'is_default' => true, 'status' => true]);
        $session = AcademicSession::create(['school_id' => $school->id, 'name' => '2026-2027', 'is_current' => true, 'status' => true]);

        config(['classivo.school_id' => $school->id]);
        app(CurrentContext::class)->setSchoolId($school->id)->setBranchId($branch->id)->setSessionId($session->id);

        return [$school, $branch, $session];
    }

    protected function makeStudent(): Student
    {
        static $n = 0;
        $n++;

        return Student::create(['admission_no' => 'ADM-'.$n, 'first_name' => 'Student', 'last_name' => (string) $n]);
    }

    protected function makeRoom(int $capacity = 2, array $room = [], array $hostel = []): HostelRoom
    {
        static $n = 0;
        $n++;

        $h = Hostel::create(array_merge(['name' => "Hostel $n", 'type' => 'boys', 'status' => true], $hostel));

        return HostelRoom::create(array_merge([
            'hostel_id' => $h->id, 'room_no' => "R$n", 'capacity' => $capacity, 'status' => true,
        ], $room));
    }

    /** A signed-in user holding exactly the given permissions (none = deny everything). */
    protected function userWith(array $permissions = []): StubUser
    {
        static $n = 0;
        $n++;

        $user = StubUser::create(['name' => 'User '.$n, 'email' => "user{$n}@example.com", 'password' => 'secret']);

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $user->givePermissionTo($permissions);
        $this->actingAs($user);

        return $user;
    }
}
