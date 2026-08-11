<?php

use App\Models\Routine;
use Inertia\Testing\AssertableInertia as Assert;

test('index lists all routines regardless of date', function () {
    $routines = Routine::factory()->count(3)->create();

    $this->get('/routines')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Routine/Index')
            ->has('routines', 3)
        );

    expect($routines)->toHaveCount(3);
});

test('store creates a routine', function () {
    $this->post('/routines', ['title' => 'Morning run', 'time' => '06:30'])
        ->assertRedirect();

    $this->assertDatabaseHas('routines', [
        'title' => 'Morning run',
        'time' => '06:30',
    ]);
});

test('store creates a routine with a start and end time', function () {
    $this->post('/routines', ['title' => 'Gym', 'time' => '06:00', 'end_time' => '07:00'])
        ->assertRedirect();

    $this->assertDatabaseHas('routines', [
        'title' => 'Gym',
        'time' => '06:00',
        'end_time' => '07:00',
    ]);
});

test('store validates required title, time format, and end time ordering', function () {
    $this->post('/routines', ['title' => ''])
        ->assertSessionHasErrors('title');

    $this->post('/routines', ['title' => 'Stretch', 'time' => 'not-a-time'])
        ->assertSessionHasErrors('time');

    $this->post('/routines', ['title' => 'Stretch', 'end_time' => '07:00'])
        ->assertSessionHasErrors('time');

    $this->post('/routines', ['title' => 'Stretch', 'time' => '07:00', 'end_time' => '06:00'])
        ->assertSessionHasErrors('end_time');
});

test('store allows multiple routines to share the same time', function () {
    $this->post('/routines', ['title' => 'Stretch', 'time' => '07:00'])->assertRedirect();
    $this->post('/routines', ['title' => 'Coffee', 'time' => '07:00'])->assertRedirect();

    $this->assertDatabaseCount('routines', 2);
    $this->assertDatabaseHas('routines', ['title' => 'Stretch', 'time' => '07:00']);
    $this->assertDatabaseHas('routines', ['title' => 'Coffee', 'time' => '07:00']);
});

test('update modifies a routine', function () {
    $routine = Routine::factory()->create(['title' => 'Old title', 'time' => null, 'end_time' => null]);

    $this->put("/routines/{$routine->id}", ['title' => 'New title', 'time' => '07:00', 'end_time' => '08:00'])
        ->assertRedirect();

    expect($routine->fresh())
        ->title->toBe('New title')
        ->time->toBe('07:00')
        ->end_time->toBe('08:00');
});

test('destroy permanently removes a routine', function () {
    $routine = Routine::factory()->create();

    $this->delete("/routines/{$routine->id}")
        ->assertRedirect();

    $this->assertDatabaseMissing('routines', ['id' => $routine->id]);
});
