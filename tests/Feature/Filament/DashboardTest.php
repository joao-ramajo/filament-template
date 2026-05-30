<?php

declare(strict_types=1);

use App\Models\Agreement;
use App\Models\Customer;
use App\Models\MonthlyGoal;
use App\Models\User;

it('shows an empty state on the summary dashboard when there is no goal for the selected period', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Resumo')
        ->assertSee('Meta do Mês')
        ->assertSee('R$ 0,00')
        ->assertDontSee('Acordos que precisam de atenção')
        ->assertDontSee('Acordos vencidos');
});

it('shows the selected month summary data on the dashboard', function (): void {
    $user = User::factory()->create();
    $monthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $user->id,
        'target_amount' => 100000,
        'month' => 5,
        'year' => 2026,
    ]);
    $customer = Customer::factory()->create([
        'user_id' => $user->id,
        'name' => 'Cliente do resumo',
    ]);
    $otherUser = User::factory()->create();
    $otherMonthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $otherUser->id,
        'target_amount' => 999999,
        'month' => 5,
        'year' => 2026,
    ]);
    $otherCustomer = Customer::factory()->create([
        'user_id' => $otherUser->id,
        'name' => 'Cliente externo',
    ]);

    Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 50000,
        'negotiated_amount' => 50000,
        'paid_amount' => 25000,
        'status' => 'agreement_reached',
        'due_date' => today()->addDay()->toDateString(),
        'paid_at' => null,
    ]);
    Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 30000,
        'negotiated_amount' => 30000,
        'paid_amount' => 0,
        'status' => 'negotiating',
        'due_date' => today()->addDays(2)->toDateString(),
        'paid_at' => null,
    ]);
    Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 10000,
        'negotiated_amount' => 10000,
        'paid_amount' => 10000,
        'status' => 'finished',
        'due_date' => today()->toDateString(),
        'paid_at' => now(),
    ]);
    Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 15000,
        'negotiated_amount' => 15000,
        'paid_amount' => 0,
        'status' => 'no_agreement',
        'due_date' => today()->addDays(4)->toDateString(),
        'paid_at' => null,
    ]);
    Agreement::query()->create([
        'customer_id' => $otherCustomer->id,
        'monthly_goal_id' => $otherMonthlyGoal->id,
        'original_amount' => 999999,
        'negotiated_amount' => 999999,
        'paid_amount' => 999999,
        'status' => 'finished',
        'due_date' => today()->toDateString(),
        'paid_at' => now(),
    ]);

    $this->actingAs($user)
        ->get('/admin?filters[month]=5&filters[year]=2026')
        ->assertOk()
        ->assertSee('Resumo')
        ->assertSee('Meta do Mês')
        ->assertSee('Valor Recebido')
        ->assertSee('Fluxo de acordos')
        ->assertSee('Em negociação')
        ->assertSee('Acordos fechados')
        ->assertSee('Sem acordo')
        ->assertSee('Cobrança judicial')
        ->assertSee('Aguardando pagamento')
        ->assertSee('Pagos parcialmente')
        ->assertSee('Acordos pagos')
        ->assertSee('Processos finalizados')
        ->assertSee('Acordos que precisam de atenção')
        ->assertSee('Cliente do resumo')
        ->assertSee('R$ 1.000,00')
        ->assertSee('R$ 250,00')
        ->assertSee('1')
        ->assertSee('2')
        ->assertDontSee('Comparação financeira')
        ->assertDontSee('Acordos por status')
        ->assertDontSee('Cliente externo');
});
