<?php

namespace Classivo\Transport\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Classivo\Core\CoreServiceProvider;
use Classivo\Core\Models\AcademicSession;
use Classivo\Core\Models\Branch;
use Classivo\Core\Models\School;
use Classivo\Core\Tenancy\CurrentContext;
use Classivo\Transport\Support\TransportPermissions;
use Classivo\Transport\Tests\Support\TestPanelProvider;
use Classivo\Transport\Tests\Support\TestUser;
use Classivo\Transport\TransportServiceProvider;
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

#[WithMigration]
abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    /** @var array{0: School, 1: Branch}|null */
    private ?array $foundation = null;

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
            TransportServiceProvider::class,
            TestPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('t', 32)));
        $app['config']->set('classivo.user_model', TestUser::class);
        $app['config']->set('auth.providers.users.model', TestUser::class);
    }

    protected function defineDatabaseMigrations(): void
    {
        // The students package owns the real table; a minimal one lets the
        // assignment tests run on their own (see tests/Support/StudentFixture).
        $real = glob(__DIR__.'/../../students/database/migrations/*.php');

        $this->loadMigrationsFrom($real !== [] ? dirname($real[0]) : __DIR__.'/migrations');
    }

    protected function setUp(): void
    {
        parent::setUp();

        // spatie/laravel-permission ships its migration as a publishable stub.
        if (! Schema::hasTable('permissions')) {
            (include dirname((new \ReflectionClass(PermissionServiceProvider::class))->getFileName(), 2).'/database/migrations/create_permission_tables.php.stub')->up();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** @return array{0: School, 1: Branch} */
    protected function foundation(): array
    {
        if ($this->foundation !== null) {
            return $this->foundation;
        }

        $school = School::create(['name' => 'Demo Public School', 'code' => 'DEMO', 'status' => true]);
        $branch = Branch::create(['school_id' => $school->id, 'name' => 'Main Campus', 'code' => 'MAIN', 'is_default' => true, 'status' => true]);
        $session = AcademicSession::create(['school_id' => $school->id, 'name' => '2026-2027', 'is_current' => true, 'status' => true]);

        config(['classivo.school_id' => $school->id]);
        app(CurrentContext::class)->setSchoolId($school->id)->setBranchId($branch->id)->setSessionId($session->id);

        return $this->foundation = [$school, $branch];
    }

    /**
     * Sign in a user holding exactly $permissions (none by default: deny by default).
     *
     * @param  list<string>|'*'  $permissions
     */
    protected function signIn(array|string $permissions = []): TestUser
    {
        static $n = 0;
        $n++;

        $user = TestUser::create(['name' => 'User '.$n, 'email' => "user{$n}@example.test", 'password' => 'secret']);

        $names = $permissions === '*' ? TransportPermissions::all() : $permissions;

        foreach ($names as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $user->givePermissionTo($names);
        $this->actingAs($user);

        return $user;
    }
}
