<?php

namespace Classivo\Library\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Classivo\Core\CoreServiceProvider;
use Classivo\Core\Models\AcademicSession;
use Classivo\Core\Models\Branch;
use Classivo\Core\Models\School;
use Classivo\Core\Tenancy\CurrentContext;
use Classivo\Hr\Models\Staff;
use Classivo\Library\LibraryServiceProvider;
use Classivo\Library\Models\Book;
use Classivo\Library\Models\LibraryMember;
use Classivo\Library\Tests\Support\StubUser;
use Classivo\Library\Tests\Support\TestPanelProvider;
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
 * Runs against the REAL Classivo\Students\Models\Student and
 * Classivo\Hr\Models\Staff (the config defaults), not stubs.
 */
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
            LibraryServiceProvider::class,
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
        $this->loadMigrationsFrom(__DIR__.'/../../hr/database/migrations');
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('permissions')) {
            (include __DIR__.'/../vendor/spatie/laravel-permission/database/migrations/create_permission_tables.php.stub')->up();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** School, branch and session pinned on the tenancy context, as the web middleware would. */
    protected function foundation(): array
    {
        $school = School::create(['name' => 'Demo Public School', 'code' => 'DEMO', 'status' => true]);
        $branch = Branch::create(['school_id' => $school->id, 'name' => 'Main Campus', 'code' => 'MAIN', 'is_default' => true, 'status' => true]);
        $session = AcademicSession::create(['school_id' => $school->id, 'name' => '2026-2027', 'is_current' => true, 'status' => true]);

        config(['classivo.school_id' => $school->id]);
        app(CurrentContext::class)->setSchoolId($school->id)->setBranchId($branch->id)->setSessionId($session->id);

        return [$school, $branch, $session];
    }

    /** A signed-in user holding exactly the given library permissions (none = deny everything). */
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

    protected function makeBook(array $overrides = []): Book
    {
        static $seq = 0;
        $seq++;

        return Book::create(array_merge([
            'title' => 'Test Book '.$seq,
            'book_no' => 'TST-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'quantity' => 2,
            'status' => true,
        ], $overrides));
    }

    protected function makeMember(array $overrides = []): LibraryMember
    {
        static $n = 0;
        $n++;

        $student = Student::create([
            'admission_no' => 'ADM-'.$n,
            'first_name' => 'Student',
            'last_name' => (string) $n,
        ]);

        return LibraryMember::create(array_merge([
            'student_id' => $student->id,
            'max_books' => 5,
            'status' => 'active',
        ], $overrides));
    }

    protected function makeStaffMember(): LibraryMember
    {
        static $n = 0;
        $n++;

        $staff = Staff::create([
            'employee_id' => 'EMP-'.$n,
            'first_name' => 'Teacher',
            'last_name' => (string) $n,
            'joining_date' => '2025-04-01',
            'status' => 'active',
        ]);

        return LibraryMember::create(['staff_id' => $staff->id, 'max_books' => 5, 'status' => 'active']);
    }
}
