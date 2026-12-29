<?php

namespace Classivo\OnlineExams\Tests\Feature;

use Classivo\OnlineExams\Support\Authorize;
use Classivo\OnlineExams\Tests\Support\User;
use Classivo\OnlineExams\Tests\TestCase;
use Illuminate\Support\Facades\Gate;

class PermissionTest extends TestCase
{
    public function test_every_ability_is_denied_by_default_for_guests_and_plain_users(): void
    {
        foreach (array_keys(config('classivo-online-exams.abilities')) as $key) {
            $this->assertFalse(Authorize::can($key), "guest / {$key}");
        }

        $this->actingAs(User::create(['name' => 'Teacher']));

        foreach (array_keys(config('classivo-online-exams.abilities')) as $key) {
            $this->assertFalse(Authorize::can($key), "plain user / {$key}");
        }
    }

    public function test_only_the_granted_permission_opens(): void
    {
        $user = $this->grant(User::create(['name' => 'Teacher']), 'online_exam.grade');
        $this->actingAs($user);

        $this->assertTrue(Authorize::can('grade'));
        $this->assertFalse(Authorize::can('publish_results'));
        $this->assertFalse(Authorize::can('manage_exams'));
    }

    public function test_missing_permission_row_is_denied_not_an_error(): void
    {
        $this->actingAs(User::create(['name' => 'Teacher']));

        $this->assertFalse(Gate::allows('online_exam.publish_results'));
    }

    public function test_host_defined_gate_wins(): void
    {
        Gate::define('online_exam.take', fn ($user = null) => true);

        $this->assertTrue(Authorize::can('take'));
    }
}
