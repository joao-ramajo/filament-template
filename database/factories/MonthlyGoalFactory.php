<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\MonthlyGoal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonthlyGoal>
 */
class MonthlyGoalFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'target_amount' => fake()->numberBetween(10_000, 500_000),
            'month' => fake()->numberBetween(1, 12),
            'year' => (int) now()->year,
            'final_amount' => null,
            'closed_at' => null,
        ];
    }
}
