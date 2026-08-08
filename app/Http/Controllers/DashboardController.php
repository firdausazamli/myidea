<?php

namespace App\Http\Controllers;

use App\Enums\MilestoneStatus;
use App\Enums\TaskStatus;
use App\Models\Idea;
use App\Models\Milestone;
use App\Models\Task;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(): Response
    {
        return Inertia::render('Dashboard', [
            'dueTasks' => Task::query()
                ->where('status', '!=', TaskStatus::Done)
                ->whereNotNull('due_date')
                ->where('due_date', '<=', Carbon::today()->endOfDay())
                ->orderBy('due_date')
                ->select('id', 'title', 'due_date', 'status', 'priority')
                ->get(),
            'activeMilestones' => Milestone::query()
                ->where('status', MilestoneStatus::Active)
                ->withCount([
                    'tasks',
                    'tasks as done_tasks_count' => fn ($query) => $query->where('status', TaskStatus::Done),
                ])
                ->orderByRaw('target_date IS NULL, target_date asc')
                ->limit(5)
                ->get(),
            'recentIdeas' => Idea::query()
                ->latest()
                ->limit(5)
                ->get(),
            'stats' => [
                'openTasks' => Task::query()->where('status', '!=', TaskStatus::Done)->count(),
                'completedThisWeek' => Task::query()
                    ->where('status', TaskStatus::Done)
                    ->whereBetween('updated_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
                    ->count(),
                'activeMilestones' => Milestone::query()->where('status', MilestoneStatus::Active)->count(),
            ],
        ]);
    }
}
