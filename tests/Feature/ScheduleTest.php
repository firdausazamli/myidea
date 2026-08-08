<?php

use App\Models\Milestone;
use App\Models\Task;
use Inertia\Testing\AssertableInertia as Assert;

test('schedule only includes tasks and milestones that have dates set', function () {
    $dueTask = Task::factory()->create(['due_date' => now()->addDays(3)]);
    Task::factory()->create(['due_date' => null]);

    $milestoneWithTarget = Milestone::factory()->create(['target_date' => now()->addWeek()]);
    Milestone::factory()->create(['target_date' => null]);

    $this->get('/schedule')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Schedule/Index')
            ->has('tasks', 1)
            ->where('tasks.0.id', $dueTask->id)
            ->has('milestones', 1)
            ->where('milestones.0.id', $milestoneWithTarget->id)
        );
});

test('schedule exposes the time of day for tasks and milestones', function () {
    $task = Task::factory()->create(['due_date' => now()->addDay(), 'due_time' => '14:30']);
    $milestone = Milestone::factory()->create(['target_date' => now()->addDay(), 'target_time' => '09:00']);

    $this->get('/schedule')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Schedule/Index')
            ->where('tasks.0.due_time', '14:30')
            ->where('milestones.0.target_time', '09:00')
        );

    expect($task->due_time)->toBe('14:30');
    expect($milestone->target_time)->toBe('09:00');
});

test('schedule exposes status and priority options for the inline create/edit panel', function () {
    $this->get('/schedule')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Schedule/Index')
            ->has('taskStatuses', 3)
            ->has('taskPriorities', 3)
            ->has('milestoneStatuses', 3)
        );
});
