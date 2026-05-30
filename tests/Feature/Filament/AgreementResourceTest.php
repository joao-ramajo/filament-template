<?php

declare(strict_types=1);

use App\Filament\Resources\Agreements\Pages\CreateAgreement;
use App\Filament\Resources\Agreements\Pages\EditAgreement;
use App\Filament\Resources\Agreements\Pages\ListAgreements;
use App\Models\Agreement;
use App\Models\Customer;
use App\Models\MonthlyGoal;
use App\Models\User;
use Livewire\Livewire;

it('lists only agreements that belong to the authenticated user', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $customer = Customer::factory()->create([
        'user_id' => $user->id,
        'name' => 'Cliente do dono',
    ]);
    $monthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $user->id,
        'month' => 5,
        'year' => 2026,
    ]);

    $otherCustomer = Customer::factory()->create([
        'user_id' => $otherUser->id,
        'name' => 'Cliente externo',
    ]);
    $otherMonthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $otherUser->id,
        'month' => 6,
        'year' => 2026,
    ]);

    Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 125000,
        'negotiated_amount' => 100000,
        'paid_amount' => 50000,
        'status' => 'agreement_reached',
        'due_date' => '2026-05-31',
        'paid_at' => null,
    ]);

    Agreement::query()->create([
        'customer_id' => $otherCustomer->id,
        'monthly_goal_id' => $otherMonthlyGoal->id,
        'original_amount' => 250000,
        'negotiated_amount' => 200000,
        'paid_amount' => 0,
        'status' => 'initial_contact',
        'due_date' => '2026-06-15',
        'paid_at' => null,
    ]);

    $this->actingAs($user);

    Livewire::test(ListAgreements::class)
        ->assertSee('Cliente do dono')
        ->assertDontSee('Cliente externo')
        ->assertSee('1.250,00')
        ->assertSee('Acordo realizado');
});

it('creates an agreement storing money fields in cents', function (): void {
    $user = User::factory()->create();
    $customer = Customer::factory()->create([
        'user_id' => $user->id,
        'name' => 'Cliente do teste',
    ]);
    $monthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $user->id,
        'month' => 5,
        'year' => 2026,
        'target_amount' => 5000000,
    ]);

    $this->actingAs($user);

    Livewire::test(CreateAgreement::class)
        ->set('data.customer_id', (string) $customer->id)
        ->set('data.monthly_goal_id', (string) $monthlyGoal->id)
        ->set('data.original_amount', '1.000,00')
        ->set('data.negotiated_amount', '900,50')
        ->set('data.paid_amount', '0,00')
        ->set('data.status', 'not_contacted')
        ->set('data.due_date', '2026-05-31')
        ->set('data.paid_at')
        ->call('create')
        ->assertHasNoErrors();

    $agreement = Agreement::query()->sole();

    expect($agreement->customer_id)->toBe($customer->id)
        ->and($agreement->monthly_goal_id)->toBe($monthlyGoal->id)
        ->and($agreement->original_amount)->toBe(100000)
        ->and($agreement->negotiated_amount)->toBe(90050)
        ->and($agreement->paid_amount)->toBe(0)
        ->and($agreement->status->value)->toBe('not_contacted');
});

it('accepts brazilian decimal values in money inputs and stores cents correctly', function (): void {
    $user = User::factory()->create();
    $customer = Customer::factory()->create([
        'user_id' => $user->id,
    ]);
    $monthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $user->id,
        'month' => 5,
        'year' => 2026,
    ]);

    $this->actingAs($user);

    Livewire::test(CreateAgreement::class)
        ->set('data.customer_id', (string) $customer->id)
        ->set('data.monthly_goal_id', (string) $monthlyGoal->id)
        ->set('data.original_amount', '250,95')
        ->set('data.negotiated_amount', '1000,00')
        ->set('data.paid_amount', '10,99')
        ->set('data.status', 'agreement_reached')
        ->set('data.due_date', '2026-05-31')
        ->call('create')
        ->assertHasNoErrors();

    $agreement = Agreement::query()->sole();

    expect($agreement->original_amount)->toBe(25095)
        ->and($agreement->negotiated_amount)->toBe(100000)
        ->and($agreement->paid_amount)->toBe(1099);
});

it('accepts dot as decimal separator in money inputs', function (): void {
    $user = User::factory()->create();
    $customer = Customer::factory()->create([
        'user_id' => $user->id,
    ]);
    $monthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $user->id,
        'month' => 5,
        'year' => 2026,
    ]);

    $this->actingAs($user);

    Livewire::test(CreateAgreement::class)
        ->set('data.customer_id', (string) $customer->id)
        ->set('data.monthly_goal_id', (string) $monthlyGoal->id)
        ->set('data.original_amount', '250.95')
        ->set('data.negotiated_amount', '1000.00')
        ->set('data.paid_amount', '10.99')
        ->set('data.status', 'agreement_reached')
        ->set('data.due_date', '2026-05-31')
        ->call('create')
        ->assertHasNoErrors();

    $agreement = Agreement::query()->sole();

    expect($agreement->original_amount)->toBe(25095)
        ->and($agreement->negotiated_amount)->toBe(100000)
        ->and($agreement->paid_amount)->toBe(1099);
});

it('accepts integer money inputs as reais and stores them in cents', function (): void {
    $user = User::factory()->create();
    $customer = Customer::factory()->create([
        'user_id' => $user->id,
    ]);
    $monthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $user->id,
        'month' => 5,
        'year' => 2026,
    ]);

    $this->actingAs($user);

    Livewire::test(CreateAgreement::class)
        ->set('data.customer_id', (string) $customer->id)
        ->set('data.monthly_goal_id', (string) $monthlyGoal->id)
        ->set('data.original_amount', '100')
        ->set('data.negotiated_amount', '1000')
        ->set('data.paid_amount', '10')
        ->set('data.status', 'agreement_reached')
        ->set('data.due_date', '2026-05-31')
        ->call('create')
        ->assertHasNoErrors();

    $agreement = Agreement::query()->sole();

    expect($agreement->original_amount)->toBe(10000)
        ->and($agreement->negotiated_amount)->toBe(100000)
        ->and($agreement->paid_amount)->toBe(1000);
});

it('rejects paid amount greater than negotiated amount', function (): void {
    $user = User::factory()->create();
    $customer = Customer::factory()->create([
        'user_id' => $user->id,
    ]);
    $monthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    Livewire::test(CreateAgreement::class)
        ->set('data.customer_id', (string) $customer->id)
        ->set('data.monthly_goal_id', (string) $monthlyGoal->id)
        ->set('data.original_amount', '1.000,00')
        ->set('data.negotiated_amount', '900,50')
        ->set('data.paid_amount', '950,00')
        ->set('data.status', 'agreement_reached')
        ->set('data.due_date', '2026-05-31')
        ->call('create')
        ->assertHasErrors(['data.paid_amount']);

    expect(Agreement::query()->count())->toBe(0);
});

it('does not allow creating an agreement with a customer from another user', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $customer = Customer::factory()->create([
        'user_id' => $otherUser->id,
    ]);
    $monthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    Livewire::test(CreateAgreement::class)
        ->set('data.customer_id', (string) $customer->id)
        ->set('data.monthly_goal_id', (string) $monthlyGoal->id)
        ->set('data.original_amount', '1.000,00')
        ->set('data.negotiated_amount', '900,50')
        ->set('data.paid_amount', '0,00')
        ->set('data.status', 'not_contacted')
        ->set('data.due_date', '2026-05-31')
        ->call('create')
        ->assertHasErrors(['data.customer_id']);

    expect(Agreement::query()->count())->toBe(0);
});

it('formats money fields on edit and saves them back in cents', function (): void {
    $user = User::factory()->create();
    $customer = Customer::factory()->create([
        'user_id' => $user->id,
    ]);
    $monthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $user->id,
        'month' => 5,
        'year' => 2026,
    ]);
    $agreement = Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 100000,
        'negotiated_amount' => 90050,
        'paid_amount' => 0,
        'status' => 'not_contacted',
        'due_date' => '2026-05-31',
        'paid_at' => null,
    ]);

    $this->actingAs($user);

    Livewire::test(EditAgreement::class, ['record' => $agreement->getRouteKey()])
        ->set('data.original_amount', '1.500,75')
        ->set('data.negotiated_amount', '1.200,00')
        ->set('data.paid_amount', '300,25')
        ->set('data.status', 'agreement_reached')
        ->set('data.due_date', '2026-06-05')
        ->call('save')
        ->assertHasNoErrors();

    $agreement->refresh();

    expect($agreement->original_amount)->toBe(150075)
        ->and($agreement->negotiated_amount)->toBe(120000)
        ->and($agreement->paid_amount)->toBe(30025)
        ->and($agreement->status->value)->toBe('agreement_reached')
        ->and($agreement->due_date->format('Y-m-d'))->toBe('2026-06-05');
});
