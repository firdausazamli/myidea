<?php

namespace Database\Seeders;

use App\Models\Routine;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class RoutineSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $weekStart = Carbon::now()->startOfWeek();

        $morningRun = Routine::create([
            'title' => 'Morning run',
            'time' => '06:00',
            'track_weekly' => true,
        ]);
        $morningRun->completions()->create(['date' => $weekStart->clone()->addDays(0)]);
        $morningRun->completions()->create(['date' => $weekStart->clone()->addDays(2)]);
        $morningRun->completions()->create(['date' => $weekStart->clone()->addDays(4)]);
        // From a previous week, to show completions persist even though the grid only shows this week.
        $morningRun->completions()->create(['date' => $weekStart->clone()->subWeek()->addDays(1)]);

        $gym = Routine::create([
            'title' => 'Gym',
            'time' => '06:30',
            'end_time' => '07:30',
            'track_weekly' => true,
        ]);
        $gym->completions()->create(['date' => $weekStart->clone()->addDays(1)]);
        $gym->completions()->create(['date' => $weekStart->clone()->addDays(3)]);

        $readABook = Routine::create([
            'title' => 'Read a book',
            'time' => null,
            'track_weekly' => true,
        ]);
        $readABook->completions()->create(['date' => $weekStart->clone()->addDays(0)]);

        // Two routines sharing the same time slot, to show the grid stacking them.
        Routine::create(['title' => 'Coffee', 'time' => '07:00']);
        Routine::create(['title' => 'Stretch', 'time' => '07:00']);

        Routine::create(['title' => 'Meditate']);
    }
}
