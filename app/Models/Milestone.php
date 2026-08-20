<?php

namespace App\Models;

use App\Enums\MilestoneStatus;
use App\Enums\TaskStatus;
use Database\Factories\MilestoneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property Carbon|null $target_date
 * @property string|null $target_time
 * @property MilestoneStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int $progress
 */
#[Fillable(['title', 'description', 'target_date', 'target_time', 'status'])]
#[Hidden(['done_tasks_count'])]
class Milestone extends Model
{
    /** @use HasFactory<MilestoneFactory> */
    use HasFactory;

    protected $appends = ['progress'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_date' => 'date:Y-m-d',
            'status' => MilestoneStatus::class,
        ];
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function progressPercentage(): int
    {
        $total = $this->tasks->count();

        if ($total === 0) {
            return 0;
        }

        $done = $this->tasks->where('status', TaskStatus::Done)->count();

        return (int) round(($done / $total) * 100);
    }

    protected function progress(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (array_key_exists('tasks_count', $this->attributes)) {
                    $total = (int) $this->attributes['tasks_count'];
                    $done = (int) ($this->attributes['done_tasks_count'] ?? 0);

                    return $total > 0 ? (int) round($done / $total * 100) : 0;
                }

                return $this->relationLoaded('tasks') ? $this->progressPercentage() : 0;
            },
        );
    }
}
