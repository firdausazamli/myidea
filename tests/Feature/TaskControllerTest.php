<?php

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Idea;
use App\Models\Milestone;
use App\Models\Task;
use Inertia\Testing\AssertableInertia as Assert;

test('index displays tasks and can filter by status, priority, idea, and milestone', function () {
    $idea = Idea::factory()->create();
    $milestone = Milestone::factory()->create();

    $matching = Task::factory()->for($idea)->for($milestone)->create([
        'status' => TaskStatus::InProgress,
        'priority' => TaskPriority::High,
    ]);
    Task::factory()->create([
        'status' => TaskStatus::Todo,
        'priority' => TaskPriority::Low,
    ]);

    $this->get('/tasks')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Tasks/Index')->has('tasks', 2));

    $this->get('/tasks?'.http_build_query([
        'status' => 'in_progress',
        'priority' => 'high',
        'idea_id' => $idea->id,
        'milestone_id' => $milestone->id,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Tasks/Index')
            ->has('tasks', 1)
            ->where('tasks.0.id', $matching->id)
        );
});

test('index exposes due_date without a timezone shift', function () {
    $task = Task::factory()->create(['due_date' => '2026-08-20']);

    $this->get('/tasks')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Tasks/Index')
            ->where('tasks.0.id', $task->id)
            ->where('tasks.0.due_date', '2026-08-20')
        );
});

test('store creates a standalone task', function () {
    $this->post('/tasks', ['title' => 'Ship the feature'])
        ->assertRedirect();

    $this->assertDatabaseHas('tasks', [
        'title' => 'Ship the feature',
        'status' => 'todo',
        'priority' => 'med',
        'idea_id' => null,
        'milestone_id' => null,
    ]);
});

test('store creates a task linked to an idea', function () {
    $idea = Idea::factory()->create();

    $this->post('/tasks', [
        'title' => $idea->title,
        'idea_id' => $idea->id,
    ])->assertRedirect();

    $this->assertDatabaseHas('tasks', [
        'title' => $idea->title,
        'idea_id' => $idea->id,
    ]);
});

test('store validates required title', function () {
    $this->post('/tasks', ['title' => ''])
        ->assertSessionHasErrors('title');
});

test('show displays a task with its idea and milestone', function () {
    $idea = Idea::factory()->create();
    $milestone = Milestone::factory()->create();
    $task = Task::factory()->for($idea)->for($milestone)->create();

    $this->get("/tasks/{$task->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Tasks/Show')
            ->where('task.id', $task->id)
            ->where('task.idea.id', $idea->id)
            ->where('task.milestone.id', $milestone->id)
        );
});

test('update modifies a task and can attach it to a milestone', function () {
    $task = Task::factory()->create(['status' => TaskStatus::Todo]);
    $milestone = Milestone::factory()->create();

    $this->put("/tasks/{$task->id}", [
        'title' => $task->title,
        'description' => $task->description,
        'status' => 'done',
        'priority' => 'high',
        'due_date' => null,
        'idea_id' => null,
        'milestone_id' => $milestone->id,
    ])->assertRedirect();

    expect($task->fresh())
        ->status->toBe(TaskStatus::Done)
        ->milestone_id->toBe($milestone->id);
});

test('update can set a due time and rejects an invalid format', function () {
    $task = Task::factory()->create(['due_date' => now(), 'due_time' => null]);

    $this->put("/tasks/{$task->id}", [
        'title' => $task->title,
        'status' => $task->status->value,
        'priority' => $task->priority->value,
        'due_date' => $task->due_date->toDateString(),
        'due_time' => '14:30',
    ])->assertRedirect();

    expect($task->fresh()->due_time)->toBe('14:30');

    $this->put("/tasks/{$task->id}", [
        'title' => $task->title,
        'status' => $task->status->value,
        'priority' => $task->priority->value,
        'due_time' => 'not-a-time',
    ])->assertSessionHasErrors('due_time');
});

test('destroy deletes a task and redirects to the index', function () {
    $task = Task::factory()->create();

    $this->delete("/tasks/{$task->id}")
        ->assertRedirect('/tasks');

    $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
});
