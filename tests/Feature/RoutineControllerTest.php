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
            ->has('weekDates', 7)
        );

    expect($routines)->toHaveCount(3);
});

test('index exposes every completion for weekly-tracked routines, including past weeks', function () {
    $routine = Routine::factory()->create(['track_weekly' => true, 'time' => '06:00']);
    $routine->completions()->create(['date' => now()->startOfWeek()->toDateString()]);
    $routine->completions()->create(['date' => now()->subWeeks(2)->toDateString()]);

    $this->get('/routines')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('routines.0.id', $routine->id)
            ->has('routines.0.completions', 2)
        );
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

test('update can mark a routine for weekly tracking', function () {
    $routine = Routine::factory()->create(['track_weekly' => false]);

    $this->put("/routines/{$routine->id}", ['title' => $routine->title, 'track_weekly' => true])
        ->assertRedirect();

    expect($routine->fresh()->track_weekly)->toBeTrue();
});

test('store allows enabling a timer when tracked weekly with an end time', function () {
    $this->post('/routines', [
        'title' => 'Gym',
        'time' => '06:00',
        'end_time' => '07:00',
        'track_weekly' => true,
        'has_timer' => true,
    ])->assertRedirect();

    $this->assertDatabaseHas('routines', ['title' => 'Gym', 'has_timer' => true]);
});

test('store rejects a timer without weekly tracking or an end time', function () {
    $this->post('/routines', [
        'title' => 'Gym',
        'time' => '06:00',
        'track_weekly' => false,
        'has_timer' => true,
    ])->assertSessionHasErrors('has_timer');

    $this->post('/routines', [
        'title' => 'Gym',
        'time' => '06:00',
        'track_weekly' => true,
        'has_timer' => true,
    ])->assertSessionHasErrors('has_timer');
});

test('destroy permanently removes a routine', function () {
    $routine = Routine::factory()->create();

    $this->delete("/routines/{$routine->id}")
        ->assertRedirect();

    $this->assertDatabaseMissing('routines', ['id' => $routine->id]);
});

test('toggling a routine completion creates then removes it', function () {
    $routine = Routine::factory()->create(['track_weekly' => true]);
    $date = now()->toDateString();

    $this->post("/routines/{$routine->id}/completions", ['date' => $date])
        ->assertRedirect();

    $this->assertDatabaseHas('routine_completions', ['routine_id' => $routine->id, 'date' => $date]);

    $this->post("/routines/{$routine->id}/completions", ['date' => $date])
        ->assertRedirect();

    $this->assertDatabaseMissing('routine_completions', ['routine_id' => $routine->id, 'date' => $date]);
});

test('toggling a completion validates the date format', function () {
    $routine = Routine::factory()->create(['track_weekly' => true]);

    $this->post("/routines/{$routine->id}/completions", ['date' => 'not-a-date'])
        ->assertSessionHasErrors('date');
});
