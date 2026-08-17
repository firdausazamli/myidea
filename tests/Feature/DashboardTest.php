<?php

use App\Enums\MilestoneStatus;
use App\Enums\TaskStatus;
use App\Models\Idea;
use App\Models\Milestone;
use App\Models\Routine;
use App\Models\Task;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('dashboard shows due tasks, active milestones, recent ideas, routines, and stats', function () {
    $overdueTask = Task::factory()->create([
        'status' => TaskStatus::Todo,
        'due_date' => Carbon::yesterday(),
    ]);
    Task::factory()->create([
        'status' => TaskStatus::Todo,
        'due_date' => Carbon::tomorrow(),
    ]);
    Task::factory()->create([
        'status' => TaskStatus::Done,
        'due_date' => Carbon::yesterday(),
        'updated_at' => now(),
    ]);

    $activeMilestone = Milestone::factory()->create(['status' => MilestoneStatus::Active]);
    Milestone::factory()->create(['status' => MilestoneStatus::Planned]);

    $idea = Idea::factory()->create();

    $completedRoutine = Routine::factory()->create(['title' => 'Morning run', 'track_weekly' => true]);
    $completedRoutine->completions()->create(['date' => Carbon::today()]);
    Routine::factory()->create(['title' => 'Evening read']);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('dueTasks', 1)
            ->where('dueTasks.0.id', $overdueTask->id)
            ->has('activeMilestones', 1)
            ->where('activeMilestones.0.id', $activeMilestone->id)
            ->has('recentIdeas')
            ->has('weeklyGoalRoutines', 1)
            ->where('weeklyGoalRoutines.0.id', $completedRoutine->id)
            ->where('stats.openTasks', 2)
            ->where('stats.completedThisWeek', 1)
            ->where('stats.activeMilestones', 1)
            ->where('stats.routinesCompletedToday', 1)
            ->where('stats.routinesTotal', 2)
        );

    expect($idea)->not->toBeNull();
});
