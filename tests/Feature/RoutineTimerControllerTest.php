<?php

use App\Models\Routine;
use Illuminate\Support\Carbon;

test('start begins a timer for a routine with a timer enabled', function () {
    Carbon::setTestNow('2026-08-18 06:00:00');

    $routine = Routine::factory()->create([
        'time' => '06:00',
        'end_time' => '07:00',
        'track_weekly' => true,
        'has_timer' => true,
    ]);

    $this->post("/routines/{$routine->id}/timer/start")
        ->assertRedirect();

    expect($routine->fresh()->timer_started_at)->not->toBeNull();

    Carbon::setTestNow();
});

test('start allows starting well before the scheduled start time', function () {
    Carbon::setTestNow('2026-08-18 04:00:00');

    $routine = Routine::factory()->create([
        'time' => '06:00',
        'end_time' => '07:00',
        'track_weekly' => true,
        'has_timer' => true,
    ]);

    $this->post("/routines/{$routine->id}/timer/start")
        ->assertRedirect();

    expect($routine->fresh()->timer_started_at)->not->toBeNull();

    Carbon::setTestNow();
});

test('start is rejected once the end time has already passed', function () {
    Carbon::setTestNow('2026-08-18 07:30:00');

    $routine = Routine::factory()->create([
        'time' => '06:00',
        'end_time' => '07:00',
        'track_weekly' => true,
        'has_timer' => true,
    ]);

    $this->post("/routines/{$routine->id}/timer/start")
        ->assertStatus(422);

    expect($routine->fresh()->timer_started_at)->toBeNull();

    Carbon::setTestNow();
});

test('start is rejected for a routine without a timer enabled', function () {
    $routine = Routine::factory()->create([
        'time' => '06:00',
        'end_time' => '07:00',
        'track_weekly' => true,
        'has_timer' => false,
    ]);

    $this->post("/routines/{$routine->id}/timer/start")
        ->assertStatus(422);

    expect($routine->fresh()->timer_started_at)->toBeNull();
});

test('start is rejected for a routine without an end time', function () {
    $routine = Routine::factory()->create([
        'time' => '06:00',
        'end_time' => null,
        'track_weekly' => true,
        'has_timer' => true,
    ]);

    $this->post("/routines/{$routine->id}/timer/start")
        ->assertStatus(422);
});

test('stop clears a running timer', function () {
    $routine = Routine::factory()->create([
        'time' => '06:00',
        'end_time' => '07:00',
        'track_weekly' => true,
        'has_timer' => true,
        'timer_started_at' => now(),
    ]);

    $this->post("/routines/{$routine->id}/timer/stop")
        ->assertRedirect();

    expect($routine->fresh()->timer_started_at)->toBeNull();
});
