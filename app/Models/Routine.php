<?php

namespace App\Models;

use Database\Factories\RoutineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string|null $time
 * @property string|null $end_time
 * @property bool $track_weekly
 * @property bool $has_timer
 * @property Carbon|null $timer_started_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'time', 'end_time', 'track_weekly', 'has_timer', 'timer_started_at'])]
class Routine extends Model
{
    /** @use HasFactory<RoutineFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'track_weekly' => 'boolean',
            'has_timer' => 'boolean',
            'timer_started_at' => 'datetime',
        ];
    }

    /**
     * The routine's end time for today, based on its end time.
     */
    public function timerEndsAtToday(): ?Carbon
    {
        if (! $this->end_time) {
            return null;
        }

        return Carbon::today()->setTimeFromTimeString($this->end_time);
    }

    /**
     * Whether the timer can still be started — any time before today's end time, including early.
     */
    public function canStartTimer(?Carbon $now = null): bool
    {
        $endsAt = $this->timerEndsAtToday();

        if ($endsAt === null) {
            return false;
        }

        return ($now ?? Carbon::now())->lessThan($endsAt);
    }

    /**
     * @return HasMany<RoutineCompletion, $this>
     */
    public function completions(): HasMany
    {
        return $this->hasMany(RoutineCompletion::class);
    }
}
