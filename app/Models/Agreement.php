<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AgreementStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $customer_id
 * @property int $monthly_goal_id
 * @property int $original_amount
 * @property int $negotiated_amount
 * @property int $paid_amount
 * @property AgreementStatus $status
 * @property Carbon $due_date
 * @property Carbon|null $paid_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Customer $customer
 * @property-read MonthlyGoal $monthlyGoal
 */
#[Fillable([
    'customer_id',
    'monthly_goal_id',
    'original_amount',
    'negotiated_amount',
    'paid_amount',
    'status',
    'due_date',
    'paid_at',
])]
class Agreement extends Model
{
    protected $table = 'agreements';

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<MonthlyGoal, $this>
     */
    public function monthlyGoal(): BelongsTo
    {
        return $this->belongsTo(MonthlyGoal::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'customer_id' => 'integer',
            'monthly_goal_id' => 'integer',
            'original_amount' => 'integer',
            'negotiated_amount' => 'integer',
            'paid_amount' => 'integer',
            'status' => AgreementStatus::class,
            'due_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }
}
