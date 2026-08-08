<?php

use App\Enums\IdeaStatus;
use App\Models\Idea;
use App\Models\Task;
use Inertia\Testing\AssertableInertia as Assert;

test('index displays ideas with task counts and can filter by status', function () {
    $considering = Idea::factory()->create(['status' => IdeaStatus::Considering]);
    $raw = Idea::factory()->create(['status' => IdeaStatus::Raw]);
    Task::factory()->for($considering)->create();

    $this->get('/ideas')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Ideas/Index')
            ->has('ideas', 2)
        );

    $this->get('/ideas?status=considering')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Ideas/Index')
            ->has('ideas', 1)
            ->where('ideas.0.id', $considering->id)
        );

    expect($raw)->not->toBeNull();
});

test('store creates an idea', function () {
    $this->post('/ideas', [
        'title' => 'A brand new idea',
        'description' => 'Some details',
    ])->assertRedirect();

    $this->assertDatabaseHas('ideas', [
        'title' => 'A brand new idea',
        'status' => 'raw',
    ]);
});

test('store validates required title', function () {
    $this->post('/ideas', ['title' => ''])
        ->assertSessionHasErrors('title');
});

test('show displays an idea with its linked tasks', function () {
    $idea = Idea::factory()->create();
    $task = Task::factory()->for($idea)->create();

    $this->get("/ideas/{$idea->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Ideas/Show')
            ->where('idea.id', $idea->id)
            ->has('idea.tasks', 1)
            ->where('idea.tasks.0.id', $task->id)
        );
});

test('update modifies an idea', function () {
    $idea = Idea::factory()->create(['status' => IdeaStatus::Raw]);

    $this->put("/ideas/{$idea->id}", [
        'title' => 'Updated title',
        'description' => null,
        'status' => 'approved',
    ])->assertRedirect();

    expect($idea->fresh())
        ->title->toBe('Updated title')
        ->status->toBe(IdeaStatus::Approved);
});

test('destroy deletes an idea and redirects to the index', function () {
    $idea = Idea::factory()->create();

    $this->delete("/ideas/{$idea->id}")
        ->assertRedirect('/ideas');

    $this->assertDatabaseMissing('ideas', ['id' => $idea->id]);
});

test('destroy unlinks rather than deletes its tasks', function () {
    $idea = Idea::factory()->create();
    $task = Task::factory()->for($idea)->create();

    $this->delete("/ideas/{$idea->id}");

    expect($task->fresh()->idea_id)->toBeNull();
});
