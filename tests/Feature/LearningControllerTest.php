<?php

use App\Models\Learning;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('index lists learnings', function () {
    Learning::factory()->count(3)->create();

    $this->get('/learnings')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Learnings/Index')
            ->has('learnings', 3)
        );
});

test('index exposes learned_on without a timezone shift', function () {
    $learning = Learning::factory()->create(['learned_on' => '2026-08-20']);

    $this->get('/learnings')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Learnings/Index')
            ->where('learnings.0.id', $learning->id)
            ->where('learnings.0.learned_on', '2026-08-20')
        );
});

test('store creates a learning', function () {
    $this->post('/learnings', [
        'title' => 'Atomic Habits — start small',
        'note' => 'Tiny habits compound over time.',
        'source' => 'Atomic Habits by James Clear',
        'learned_on' => '2026-08-01',
    ])->assertRedirect();

    $this->assertDatabaseHas('learnings', [
        'title' => 'Atomic Habits — start small',
        'source' => 'Atomic Habits by James Clear',
    ]);
});

test('store allows just a title', function () {
    $this->post('/learnings', ['title' => 'A quick note'])
        ->assertRedirect();

    $this->assertDatabaseHas('learnings', ['title' => 'A quick note']);
});

test('store defaults learned_on to today when not provided', function () {
    $this->post('/learnings', ['title' => 'A quick note'])
        ->assertRedirect();

    expect(Learning::where('title', 'A quick note')->first()->learned_on->toDateString())
        ->toBe(Carbon::today()->toDateString());
});

test('store validates required title', function () {
    $this->post('/learnings', ['title' => ''])
        ->assertSessionHasErrors('title');
});

test('update modifies a learning', function () {
    $learning = Learning::factory()->create(['title' => 'Old title']);

    $this->put("/learnings/{$learning->id}", ['title' => 'New title', 'note' => 'Updated note.'])
        ->assertRedirect();

    expect($learning->fresh())
        ->title->toBe('New title')
        ->note->toBe('Updated note.');
});

test('destroy permanently removes a learning', function () {
    $learning = Learning::factory()->create();

    $this->delete("/learnings/{$learning->id}")
        ->assertRedirect();

    $this->assertDatabaseMissing('learnings', ['id' => $learning->id]);
});
