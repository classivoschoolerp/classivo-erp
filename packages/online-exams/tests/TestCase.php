<?php

namespace Classivo\OnlineExams\Tests;

use Barryvdh\DomPDF\ServiceProvider;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Classivo\Core\CoreServiceProvider;
use Classivo\Core\Models\AcademicSession;
use Classivo\Core\Models\Branch;
use Classivo\Core\Models\ClassSection;
use Classivo\Core\Models\School;
use Classivo\Core\Models\SchoolClass;
use Classivo\Core\Models\Section;
use Classivo\Core\Models\Subject;
use Classivo\OnlineExams\Models\OnlineExam;
use Classivo\OnlineExams\Models\QuestionBank;
use Classivo\OnlineExams\OnlineExamsServiceProvider;
use Classivo\OnlineExams\Services\OnlineExamService;
use Classivo\OnlineExams\Tests\Support\GuardianPanelProvider;
use Classivo\OnlineExams\Tests\Support\StudentPanelProvider;
use Classivo\OnlineExams\Tests\Support\TestPanelProvider;
use Classivo\OnlineExams\Tests\Support\User;
use Classivo\Pdf\PdfServiceProvider;
use Classivo\Students\Models\Student;
use Classivo\Students\Models\StudentSessionRecord;
use Classivo\Students\StudentsServiceProvider;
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
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected ClassSection $classSection;

    protected function getPackageProviders($app): array
    {
        return [
            PdfServiceProvider::class,
            LivewireServiceProvider::class,
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            FilamentServiceProvider::class,
            CoreServiceProvider::class,
            StudentsServiceProvider::class,
            ServiceProvider::class,
            OnlineExamsServiceProvider::class,
            PermissionServiceProvider::class,
            TestPanelProvider::class,
            StudentPanelProvider::class,
            GuardianPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $app['config']->set('classivo.school_id', 1);
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('classivo.user_model', User::class);
        $app['config']->set('auth.providers.users.model', User::class);
    }

    protected function defineDatabaseMigrations(): void
    {
        // The host application owns `users`.
        if (! Schema::hasTable('users')) {
            Schema::create('users', function ($table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('email')->nullable();
                $table->string('password')->nullable();
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('permissions')) {
            $migration = require dirname((new \ReflectionClass(PermissionServiceProvider::class))->getFileName(), 2).'/database/migrations/create_permission_tables.php.stub';
            $migration->up();
        }
    }

    /** School 1, a branch, a session, Grade 1-A. */
    protected function setUpSchool(): void
    {
        $school = School::create(['name' => 'Demo School', 'code' => 'DEMO']);
        $branch = Branch::create(['school_id' => $school->id, 'name' => 'Main', 'code' => 'MAIN', 'status' => true, 'is_default' => true]);
        $session = AcademicSession::create([
            'school_id' => $school->id, 'name' => '2026-27', 'start_date' => '2026-04-01',
            'end_date' => '2027-03-31', 'is_current' => true, 'status' => true,
        ]);

        current_context()->setSchoolId($school->id)->setBranchId($branch->id)->setSessionId($session->id);

        $class = SchoolClass::create(['name' => 'Grade 1', 'numeric_order' => 1]);
        $section = Section::create(['name' => 'A']);
        $this->classSection = ClassSection::create(['class_id' => $class->id, 'section_id' => $section->id]);
    }

    protected function makeSubject(string $name): Subject
    {
        return Subject::create(['name' => $name, 'code' => strtoupper(substr($name, 0, 3)), 'status' => true]);
    }

    /** A student in Grade 1-A, optionally linked to a login user. */
    protected function makeStudent(string $first, int $roll, ?User $user = null, ?ClassSection $in = null): Student
    {
        $student = Student::create([
            'first_name' => $first,
            'last_name' => 'Test',
            'admission_no' => 'ADM'.$roll,
            'status' => 'active',
            'user_id' => $user?->id,
        ]);

        StudentSessionRecord::create([
            'student_id' => $student->id,
            'class_section_id' => ($in ?? $this->classSection)->id,
            'roll_no' => (string) $roll,
        ]);

        return $student;
    }

    /** @return array{0: User, 1: Student} a student login holding the take permission */
    protected function studentLogin(string $first, int $roll, bool $canTake = true): array
    {
        $user = User::create(['name' => $first]);
        $student = $this->makeStudent($first, $roll, $user);

        if ($canTake) {
            $this->grant($user, 'online_exam.take');
        }

        return [$user, $student];
    }

    protected function grant(User $user, string ...$permissions): User
    {
        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
            $user->givePermissionTo($name);
        }

        return $user;
    }

    /**
     * @param  array<int, array{0: string, 1: bool}>  $options  [text, is_correct]
     * @param  array<string, mixed>  $attrs
     */
    protected function question(string $type, array $options = [], array $attrs = []): QuestionBank
    {
        $q = QuestionBank::create(array_merge([
            'type' => $type,
            'question_text' => '<p>Question ('.$type.')</p>',
            'marks' => 2,
            'negative_marks' => 1,
            'status' => true,
        ], $attrs));

        foreach ($options as $i => [$text, $correct]) {
            $q->options()->create(['option_text' => $text, 'is_correct' => $correct, 'order' => $i]);
        }

        return $q->load('options');
    }

    /** @param  array<int, QuestionBank>  $questions */
    protected function makeExam(array $questions, array $attrs = []): OnlineExam
    {
        $exam = OnlineExam::create(array_merge([
            'title' => 'Unit Test 1',
            'class_id' => $this->classSection->class_id,
            'duration_minutes' => 30,
            'pass_marks' => 2,
            'start_at' => now()->subHour(),
            'end_at' => now()->addDay(),
            'status' => true,
        ], $attrs));

        app(OnlineExamService::class)->attachManual($exam, array_map(fn (QuestionBank $q): int => $q->id, $questions));

        return $exam->refresh();
    }

    /** Right option id of a choice question. */
    protected function rightOption(QuestionBank $q): int
    {
        return (int) $q->options->firstWhere('is_correct', true)->id;
    }

    protected function wrongOption(QuestionBank $q): int
    {
        return (int) $q->options->firstWhere('is_correct', false)->id;
    }
}
