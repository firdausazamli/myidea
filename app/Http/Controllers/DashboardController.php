<?php

namespace App\Http\Controllers;

use App\Enums\MilestoneStatus;
use App\Enums\TaskStatus;
use App\Models\Idea;
use App\Models\Milestone;
use App\Models\Routine;
use App\Models\Rule;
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
        $today = Carbon::today()->toDateString();

        $this->finishElapsedTimers($today);

        $todayRoutines = Routine::query()
            ->orderByRaw('time IS NULL, time asc')
            ->with(['completions' => fn ($query) => $query->whereDate('date', $today)])
            ->get();

        $weekStart = Carbon::now()->startOfWeek(Carbon::SATURDAY);
        $weekEnd = $weekStart->copy()->addDays(6);

        $weeklyGoalRoutines = Routine::query()
            ->where('track_weekly', true)
            ->orderByRaw('time IS NULL, time asc')
            ->with(['completions' => fn ($query) => $query->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])])
            ->get();

        return Inertia::render('Dashboard', [
            'todayRoutines' => $todayRoutines,
            'weeklyGoalRoutines' => $weeklyGoalRoutines,
            'weekDates' => collect(range(0, 6))
                ->map(fn (int $offset) => $weekStart->copy()->addDays($offset)->toDateString())
                ->all(),
            'dueTasks' => Task::query()
                ->where('status', '!=', TaskStatus::Done)
                ->whereNotNull('due_date')
                ->where('due_date', '<=', Carbon::today()->endOfDay())
                ->orderBy('due_date')
                ->select('id', 'title', 'due_date', 'due_time', 'status', 'priority')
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
            'rules' => Rule::query()->oldest('id')->get(),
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
                'routinesCompletedToday' => $todayRoutines->filter(fn (Routine $routine) => $routine->completions->isNotEmpty())->count(),
                'routinesTotal' => $todayRoutines->count(),
            ],
        ]);
    }

    /**
     * Mark completion and clear the timer for any routine whose running timer has elapsed.
     */
    private function finishElapsedTimers(string $today): void
    {
        $now = Carbon::now();

        Routine::query()
            ->where('has_timer', true)
            ->whereNotNull('timer_started_at')
            ->get()
            ->each(function (Routine $routine) use ($now, $today): void {
                $endsAt = $routine->timerEndsAtToday();

                if ($endsAt === null || $now->lessThan($endsAt)) {
                    return;
                }

                $routine->completions()->firstOrCreate(['date' => $today]);
                $routine->update(['timer_started_at' => null]);
            });
    }
}
