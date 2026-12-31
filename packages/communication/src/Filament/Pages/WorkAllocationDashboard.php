<?php

namespace Classivo\Communication\Filament\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\HasCommunicationNavigation;
use Classivo\Communication\Models\Task;
use Classivo\Communication\Models\TaskAssignment;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Classivo\Hr\Models\Staff;
use Classivo\Hr\Models\StaffLeaveRequest;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

/** Work allocation board: task totals by status, overdue tasks and the open load per staff member. */
class WorkAllocationDashboard extends Page
{
    use HasCommunicationNavigation;

    protected static string $navKey = 'work_dashboard';

    protected static ?string $navGroup = 'work';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static ?int $navigationSort = 21;

    protected string $view = 'classivo-communication::pages.work-allocation-dashboard';

    public function getTitle(): string
    {
        return Lang::t('nav.work_dashboard');
    }

    public static function canAccess(): bool
    {
        return P::can(P::WORK_DASHBOARD);
    }

    /** @return array<string, mixed> */
    public function stats(): array
    {
        $total = Task::query()->count();
        $completed = Task::query()->where('status', 'completed')->count();

        $byStatus = [];
        foreach (Task::STATUSES as $key) {
            $byStatus[$key] = [
                'label' => Task::statusOptions()[$key],
                'count' => Task::query()->where('status', $key)->count(),
                'color' => Task::STATUS_COLORS[$key] ?? 'gray',
            ];
        }

        return [
            'total' => $total,
            'open' => Task::query()->open()->count(),
            'completed' => $completed,
            'overdue' => Task::query()->overdue()->count(),
            'completion_rate' => $total > 0 ? (int) round($completed / $total * 100) : 0,
            'by_status' => $byStatus,
            'overdue_list' => $this->overdueList(),
            'staff_load' => $this->staffLoad(),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    protected function overdueList(): array
    {
        return Task::query()->overdue()->withCount('assignments')->orderBy('due_at')->limit(50)->get()
            ->map(fn (Task $t): array => [
                'title' => $t->title,
                'priority' => Task::priorityOptions()[$t->priority] ?? $t->priority,
                'due' => optional($t->due_at)->format('d M Y H:i'),
                'assignees' => $t->assignments_count,
            ])->all();
    }

    /**
     * Open assignments per staff member, flagging anyone on approved leave today
     * so an overloaded or unavailable member is visible for rebalancing.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function staffLoad(): array
    {
        $rows = TaskAssignment::query()
            ->whereIn('status', ['assigned', 'in_progress', 'submitted'])
            ->selectRaw('staff_id, COUNT(*) as open_count')
            ->groupBy('staff_id')
            ->orderByDesc('open_count')
            ->limit(50)
            ->get();

        $staff = Staff::query()->whereIn('id', $rows->pluck('staff_id')->filter())->get()->keyBy('id');
        $onLeave = $this->staffOnLeaveToday();

        return $rows->map(fn ($row): array => [
            'staff' => $staff[$row->staff_id]->full_name ?? '#'.$row->staff_id,
            'open' => (int) $row->open_count,
            'on_leave' => in_array((int) $row->staff_id, $onLeave, true),
        ])->all();
    }

    /** @return array<int, int> */
    protected function staffOnLeaveToday(): array
    {
        $today = Carbon::today()->toDateString();

        return StaffLeaveRequest::query()
            ->where('status', 'approved')
            ->whereDate('from_date', '<=', $today)
            ->whereDate('to_date', '>=', $today)
            ->pluck('staff_id')
            ->map(fn ($v): int => (int) $v)
            ->all();
    }
}
