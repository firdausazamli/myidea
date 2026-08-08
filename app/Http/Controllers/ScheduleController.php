<?php

namespace App\Http\Controllers;

use App\Enums\MilestoneStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Milestone;
use App\Models\Task;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(): Response
    {
        return Inertia::render('Schedule/Index', [
            'tasks' => Task::query()
                ->whereNotNull('due_date')
                ->select('id', 'title', 'due_date', 'due_time', 'status', 'priority')
                ->get(),
            'milestones' => Milestone::query()
                ->whereNotNull('target_date')
                ->select('id', 'title', 'target_date', 'target_time', 'status')
                ->get(),
            'taskStatuses' => TaskStatus::cases(),
            'taskPriorities' => TaskPriority::cases(),
            'milestoneStatuses' => MilestoneStatus::cases(),
        ]);
    }
}
