<?php

use App\Enums\MilestoneStatus;
use App\Enums\TaskStatus;
use App\Models\Idea;
use App\Models\Milestone;
use App\Models\Routine;
use App\Models\Rule;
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

    Rule::factory()->never()->create(['title' => 'Ship on a Friday']);

    $completedRoutine = Routine::factory()->create(['title' => 'Morning run', 'track_weekly' => true]);
    $completedRoutine->completions()->create(['date' => Carbon::today()]);
    Routine::factory()->create(['title' => 'Evening read', 'track_weekly' => false]);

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
            ->has('todayRoutines', 2)
            ->has('rules', 1)
            ->where('rules.0.kind', 'never')
            ->has('weekDates', 7)
            ->where('stats.openTasks', 2)
            ->where('stats.completedThisWeek', 1)
            ->where('stats.activeMilestones', 1)
            ->where('stats.routinesCompletedToday', 1)
            ->where('stats.routinesTotal', 2)
        );

    expect($idea)->not->toBeNull();
});

test('dashboard auto-completes and clears a routine timer once its end time has passed', function () {
    Carbon::setTestNow('2026-08-18 07:30:00');

    $routine = Routine::factory()->create([
        'title' => 'Gym',
        'time' => '06:00',
        'end_time' => '07:00',
        'track_weekly' => true,
        'has_timer' => true,
        'timer_started_at' => Carbon::now()->subHours(2),
    ]);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.routinesCompletedToday', 1)
            ->where('todayRoutines.0.timer_started_at', null)
        );

    expect($routine->fresh())
        ->timer_started_at->toBeNull()
        ->completions->toHaveCount(1);

    Carbon::setTestNow();
});

test('dashboard leaves a still-running timer untouched before its end time', function () {
    Carbon::setTestNow('2026-08-18 06:30:00');

    $routine = Routine::factory()->create([
        'title' => 'Gym',
        'time' => '06:00',
        'end_time' => '07:00',
        'track_weekly' => true,
        'has_timer' => true,
        'timer_started_at' => Carbon::now(),
    ]);

    $this->get('/')->assertOk();

    expect($routine->fresh())
        ->timer_started_at->not->toBeNull()
        ->completions->toHaveCount(0);

    Carbon::setTestNow();
});
