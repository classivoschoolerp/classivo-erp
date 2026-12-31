<?php

namespace Classivo\Communication\Tests\Feature;

use Classivo\Communication\Models\Complaint;
use Classivo\Communication\Models\Diary;
use Classivo\Communication\Models\Notice;
use Classivo\Communication\Models\Task;
use Classivo\Communication\Tests\TestCase;
use Classivo\Core\Models\AcademicSession;
use Classivo\Core\Models\Branch;
use Classivo\Core\Models\School;
use Classivo\Core\Tenancy\CurrentContext;

class TenancyTest extends TestCase
{
    public function test_records_are_filed_under_the_current_school_branch_and_session(): void
    {
        $this->foundation();

        $notice = Notice::create(['title' => 'Filed']);
        $complaint = Complaint::create(['date' => '2026-12-01']);

        $this->assertSame($this->school->id, $notice->school_id);
        $this->assertSame($this->branch->id, $notice->branch_id);
        $this->assertSame($this->session->id, $notice->session_id);
        $this->assertSame($this->school->id, $complaint->school_id);
        $this->assertNull(Complaint::query()->getModel()->getAttribute('session_id'), 'complaints are not session scoped');
    }

    public function test_another_schools_records_are_invisible_once_the_context_is_resolved(): void
    {
        $this->foundation();
        Notice::create(['title' => 'Ours', 'is_published' => true]);
        Task::create(['title' => 'Our task']);

        $other = School::create(['name' => 'Other School', 'code' => 'OTH', 'status' => true]);
        $otherBranch = Branch::create(['school_id' => $other->id, 'name' => 'Main', 'code' => 'OM', 'is_default' => true, 'status' => true]);
        $otherSession = AcademicSession::create(['school_id' => $other->id, 'name' => '2026-2027', 'is_current' => true, 'status' => true]);

        $context = app(CurrentContext::class)->setSchoolId($other->id)->setBranchId($otherBranch->id)->setSessionId($otherSession->id)->markResolved();
        Notice::create(['title' => 'Theirs', 'is_published' => true]);
        Task::create(['title' => 'Their task']);

        $this->assertSame(['Theirs'], Notice::query()->pluck('title')->all());
        $this->assertSame(['Their task'], Task::query()->pluck('title')->all());

        $context->setSchoolId($this->school->id)->setBranchId($this->branch->id)->setSessionId($this->session->id);
        $this->assertSame(['Ours'], Notice::query()->pluck('title')->all());
        $this->assertSame(['Our task'], Task::query()->pluck('title')->all());
    }

    public function test_notices_follow_the_session_but_tasks_survive_a_session_rollover(): void
    {
        $this->foundation();
        Notice::create(['title' => 'Last year']);
        Task::create(['title' => 'Standing duty']);
        Diary::create(['title' => 'Circular']);

        $next = AcademicSession::create(['school_id' => $this->school->id, 'name' => '2027-2028', 'is_current' => false, 'status' => true]);
        app(CurrentContext::class)->setSessionId($next->id)->markResolved();

        $this->assertSame(0, Notice::query()->count());
        $this->assertSame(1, Task::query()->count());
        $this->assertSame(1, Diary::query()->count());
    }
}
