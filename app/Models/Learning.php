<?php

namespace App\Models;

use Database\Factories\LearningFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string|null $note
 * @property string|null $source
 * @property Carbon|null $learned_on
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'note', 'source', 'learned_on'])]
class Learning extends Model
{
    /** @use HasFactory<LearningFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'learned_on' => 'date:Y-m-d',
        ];
    }
}
