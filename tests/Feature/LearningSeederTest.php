<?php

use App\Models\Learning;
use Carbon\CarbonInterface;
use Database\Seeders\LearningSeeder;
use Illuminate\Support\Carbon;

test('it seeds a month of learnings ending today', function () {
    $this->seed(LearningSeeder::class);

    $learnings = Learning::all();

    expect($learnings)->not->toBeEmpty();

    $dates = $learnings->pluck('learned_on')->map(fn (CarbonInterface $date) => $date->toDateString());

    expect($dates->max())->toBe(Carbon::today()->toDateString())
        ->and($dates->min())->toBe(Carbon::today()->subDays(29)->toDateString());
});

test('it spreads learnings over non-consecutive days so the trunk has gaps', function () {
    $this->seed(LearningSeeder::class);

    $days = Learning::all()
        ->pluck('learned_on')
        ->map(fn (CarbonInterface $date) => $date->toDateString())
        ->unique();

    // Fewer distinct days than the span they cover means real empty stretches.
    expect($days->count())->toBeLessThan(30)
        ->and($days->count())->toBeGreaterThan(10);
});

test('it covers every state the tree renders', function () {
    $this->seed(LearningSeeder::class);

    $learnings = Learning::all();

    expect($learnings->whereNull('note'))->not->toBeEmpty()
        ->and($learnings->whereNotNull('note'))->not->toBeEmpty()
        ->and($learnings->whereNull('source'))->not->toBeEmpty();

    $sources = $learnings->whereNotNull('source')->pluck('source');

    expect($sources->filter(fn (string $source) => str_starts_with($source, 'http')))->not->toBeEmpty()
        ->and($sources->reject(fn (string $source) => str_starts_with($source, 'http')))->not->toBeEmpty();
});

test('it stacks several learnings onto at least one day', function () {
    $this->seed(LearningSeeder::class);

    $busiest = Learning::all()
        ->groupBy(fn (Learning $learning) => $learning->learned_on->toDateString())
        ->map->count()
        ->max();

    expect($busiest)->toBeGreaterThanOrEqual(3);
});

test('it captures each learning at a distinct time within its day', function () {
    $this->seed(LearningSeeder::class);

    Learning::all()
        ->groupBy(fn (Learning $learning) => $learning->learned_on->toDateString())
        ->each(function ($sameDay) {
            $timestamps = $sameDay->pluck('created_at')->map(fn (CarbonInterface $at) => $at->toDateTimeString());

            expect($timestamps->unique())->toHaveCount($sameDay->count());
        });
});
