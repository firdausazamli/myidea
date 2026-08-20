<?php

use App\Enums\MilestoneStatus;
use App\Enums\TaskStatus;
use App\Models\Idea;
use App\Models\Milestone;
use App\Models\Task;
use Inertia\Testing\AssertableInertia as Assert;

test('index displays milestones with computed progress', function () {
    $milestone = Milestone::factory()->create();
    Task::factory()->for($milestone)->create(['status' => TaskStatus::Done]);
    Task::factory()->for($milestone)->create(['status' => TaskStatus::Todo]);

    $this->get('/milestones')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Milestones/Index')
            ->has('milestones', 1)
            ->where('milestones.0.progress', 50)
            ->where('milestones.0.tasks_count', 2)
        );
});

test('index exposes target_date without a timezone shift', function () {
    $milestone = Milestone::factory()->create(['target_date' => '2026-08-20']);

    $this->get('/milestones')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Milestones/Index')
            ->where('milestones.0.id', $milestone->id)
            ->where('milestones.0.target_date', '2026-08-20')
        );
});

test('store creates a milestone', function () {
    $this->post('/milestones', ['title' => 'Launch v1'])
        ->assertRedirect();

    $this->assertDatabaseHas('milestones', [
        'title' => 'Launch v1',
        'status' => 'planned',
    ]);
});

test('show displays a milestone with its tasks and attachable options', function () {
    $milestone = Milestone::factory()->create();
    $linkedTask = Task::factory()->for($milestone)->create();
    $unlinkedTask = Task::factory()->create();
    $idea = Idea::factory()->create();

    $this->get("/milestones/{$milestone->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Milestones/Show')
            ->where('milestone.id', $milestone->id)
            ->has('milestone.tasks', 1)
            ->where('milestone.tasks.0.id', $linkedTask->id)
            ->has('availableTasks', 1)
            ->where('availableTasks.0.id', $unlinkedTask->id)
            ->has('availableIdeas', 1)
            ->where('availableIdeas.0.id', $idea->id)
        );
});

test('an existing task can be attached to a milestone via the task update endpoint', function () {
    $milestone = Milestone::factory()->create();
    $task = Task::factory()->create();

    $this->put("/tasks/{$task->id}", [
        'title' => $task->title,
        'status' => $task->status->value,
        'priority' => $task->priority->value,
        'milestone_id' => $milestone->id,
    ])->assertRedirect();

    expect($task->fresh()->milestone_id)->toBe($milestone->id);
});

test('an idea can be converted into a task linked to a milestone', function () {
    $milestone = Milestone::factory()->create();
    $idea = Idea::factory()->create();

    $this->post('/tasks', [
        'title' => $idea->title,
        'idea_id' => $idea->id,
        'milestone_id' => $milestone->id,
    ])->assertRedirect();

    $this->assertDatabaseHas('tasks', [
        'idea_id' => $idea->id,
        'milestone_id' => $milestone->id,
    ]);
});

test('update modifies a milestone', function () {
    $milestone = Milestone::factory()->create(['status' => MilestoneStatus::Planned]);

    $this->put("/milestones/{$milestone->id}", [
        'title' => $milestone->title,
        'description' => null,
        'target_date' => null,
        'status' => 'active',
    ])->assertRedirect();

    expect($milestone->fresh()->status)->toBe(MilestoneStatus::Active);
});

test('update can set a target time and rejects an invalid format', function () {
    $milestone = Milestone::factory()->create(['target_date' => now(), 'target_time' => null]);

    $this->put("/milestones/{$milestone->id}", [
        'title' => $milestone->title,
        'target_date' => $milestone->target_date->toDateString(),
        'target_time' => '09:00',
        'status' => $milestone->status->value,
    ])->assertRedirect();

    expect($milestone->fresh()->target_time)->toBe('09:00');

    $this->put("/milestones/{$milestone->id}", [
        'title' => $milestone->title,
        'target_time' => '25:99',
        'status' => $milestone->status->value,
    ])->assertSessionHasErrors('target_time');
});

test('destroy deletes a milestone and unlinks its tasks', function () {
    $milestone = Milestone::factory()->create();
    $task = Task::factory()->for($milestone)->create();

    $this->delete("/milestones/{$milestone->id}")
        ->assertRedirect('/milestones');

    $this->assertDatabaseMissing('milestones', ['id' => $milestone->id]);
    expect($task->fresh()->milestone_id)->toBeNull();
});
