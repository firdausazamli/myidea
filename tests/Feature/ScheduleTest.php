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
