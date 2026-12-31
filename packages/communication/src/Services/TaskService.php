<?php

namespace Classivo\Communication\Services;

use Classivo\Communication\Models\Task;
use Classivo\Hr\Models\Staff;
use Illuminate\Support\Facades\DB;

/** Creates and updates tasks together with their assignees and checklist. */
class TaskService
{
    public function __construct(private WorkAllocationNotifier $notifier) {}

    /**
     * @param  array<string, mixed>  $data  task columns + optional staff_ids[] and checklist[] (labels or ['label' => ...])
     */
    public function create(array $data): Task
    {
        $staffIds = (array) ($data['staff_ids'] ?? []);
        $checklist = (array) ($data['checklist'] ?? []);
        unset($data['staff_ids'], $data['checklist']);

        $task = DB::transaction(function () use ($data, $checklist): Task {
            $task = Task::create($data);
            $this->syncChecklist($task, $checklist);

            return $task;
        });

        $this->assign($task, $staffIds);

        return $task;
    }

    /** @param  array<string, mixed>  $data */
    public function update(Task $task, array $data): Task
    {
        $staffIds = array_key_exists('staff_ids', $data) ? (array) $data['staff_ids'] : null;
        $checklist = array_key_exists('checklist', $data) ? (array) $data['checklist'] : null;
        unset($data['staff_ids'], $data['checklist']);

        DB::transaction(function () use ($task, $data, $checklist): void {
            $task->update($data);

            if ($checklist !== null) {
                $this->syncChecklist($task, $checklist);
            }
        });

        if ($staffIds !== null) {
            $this->assign($task, $staffIds, detachOthers: true);
        }

        return $task->refresh();
    }

    /**
     * Assign staff to a task; each NEW assignee is notified. With $detachOthers,
     * staff not in the list who have not started are removed.
     *
     * @param  array<int, int|string>  $staffIds
     */
    public function assign(Task $task, array $staffIds, bool $detachOthers = false): void
    {
        $staffIds = array_values(array_unique(array_map('intval', $staffIds)));
        $existing = $task->assignments()->pluck('staff_id')->map(fn ($id): int => (int) $id)->all();

        if ($detachOthers) {
            $task->assignments()
                ->whereNotIn('staff_id', $staffIds ?: [0])
                ->where('status', 'assigned')
                ->delete();
        }

        foreach (array_diff($staffIds, $existing) as $staffId) {
            $staff = Staff::query()->find($staffId);

            if (! $staff) {
                continue;
            }

            $task->assignments()->create([
                'school_id' => $task->school_id,
                'branch_id' => $task->branch_id,
                'staff_id' => $staff->id,
                'status' => 'assigned',
            ]);

            $this->notifier->assigned($task, $staff);
        }

        $task->syncStatusFromAssignments();
    }

    /** @param  array<int, mixed>  $items */
    private function syncChecklist(Task $task, array $items): void
    {
        $task->checklistItems()->delete();

        foreach (array_values($items) as $i => $item) {
            $label = is_array($item) ? ($item['label'] ?? '') : (string) $item;

            if (trim($label) === '') {
                continue;
            }

            $task->checklistItems()->create([
                'school_id' => $task->school_id,
                'branch_id' => $task->branch_id,
                'label' => $label,
                'done' => (bool) (is_array($item) ? ($item['done'] ?? false) : false),
                'sort' => $i,
            ]);
        }
    }
}
