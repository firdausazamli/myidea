<?php

use App\Enums\MilestoneStatus;
use App\Enums\TaskStatus;
use App\Models\Idea;
use App\Models\Milestone;
use App\Models\Task;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('dashboard shows due tasks, active milestones, recent ideas, and stats', function () {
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

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('dueTasks', 1)
            ->where('dueTasks.0.id', $overdueTask->id)
            ->has('activeMilestones', 1)
            ->where('activeMilestones.0.id', $activeMilestone->id)
            ->has('recentIdeas')
            ->where('stats.openTasks', 2)
            ->where('stats.completedThisWeek', 1)
            ->where('stats.activeMilestones', 1)
        );

    expect($idea)->not->toBeNull();
});
