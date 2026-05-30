<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $userId = (int) $this->command->ask('Qual é o ID do usuário dono dos clientes?');
        $count = (int) ($this->command->ask('Quantos clientes deseja criar?', '10') ?? 10);

        $user = User::query()->findOrFail($userId);

        Customer::factory($count)
            ->for($user)
            ->create();

        $this->command->info("{$count} clientes criados para o usuário #{$user->id}.");
    }
}
