<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MonthlyGoalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $target_amount
 * @property int $month
 * @property int $year
 * @property int|null $final_amount
 * @property Carbon|null $closed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Collection<int, Agreement> $agreements
 */
#[Fillable([
    'user_id',
    'target_amount',
    'month',
    'year',
    'final_amount',
    'closed_at',
])]
class MonthlyGoal extends Model
{
    /** @use HasFactory<MonthlyGoalFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Agreement, $this>
     */
    public function agreements(): HasMany
    {
        return $this->hasMany(Agreement::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'target_amount' => 'integer',
            'final_amount' => 'integer',
            'month' => 'integer',
            'year' => 'integer',
            'closed_at' => 'datetime',
        ];
    }
}
