<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->company(),
            'legal_name' => fake()->company(),
            'cnpj' => sprintf(
                '%02d.%03d.%03d/%04d-%02d',
                fake()->numberBetween(10, 99),
                fake()->numberBetween(100, 999),
                fake()->numberBetween(100, 999),
                fake()->numberBetween(1000, 9999),
                fake()->numberBetween(10, 99),
            ),
            'site_url' => fake()->url(),
            'email' => fake()->companyEmail(),
            'contract' => fake()->bothify('CTR-#####'),
            'phone' => sprintf(
                '(%02d) %s-%s',
                fake()->numberBetween(11, 99),
                (string) fake()->numberBetween(1000, 99999),
                (string) fake()->numberBetween(1000, 9999),
            ),
        ];
    }
}
