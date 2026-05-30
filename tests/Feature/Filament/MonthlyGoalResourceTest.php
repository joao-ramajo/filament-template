<?php

declare(strict_types=1);

use App\Filament\Resources\MonthlyGoals\Pages\CreateMonthlyGoal;
use App\Filament\Resources\MonthlyGoals\Pages\EditMonthlyGoal;
use App\Filament\Resources\MonthlyGoals\Pages\ListMonthlyGoals;
use App\Models\MonthlyGoal;
use App\Models\User;
use Livewire\Livewire;

it('creates a monthly goal storing target amount in cents', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(CreateMonthlyGoal::class)
        ->set('data.target_amount', '1.000,00')
        ->set('data.month', '5')
        ->set('data.year', '2026')
        ->call('create')
        ->assertHasNoErrors();

    $monthlyGoal = MonthlyGoal::query()->sole();

    expect($monthlyGoal->user_id)->toBe($user->id)
        ->and($monthlyGoal->month)->toBe(5)
        ->and($monthlyGoal->year)->toBe(2026)
        ->and($monthlyGoal->target_amount)->toBe(100000);
});

it('formats target amount on edit and saves it back in cents', function (): void {
    $user = User::factory()->create();
    $monthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $user->id,
        'target_amount' => 100000,
        'month' => 5,
        'year' => 2026,
    ]);

    $this->actingAs($user);

    Livewire::test(EditMonthlyGoal::class, ['record' => $monthlyGoal->getRouteKey()])
        ->set('data.target_amount', '250,50')
        ->set('data.month', '6')
        ->set('data.year', '2026')
        ->call('save')
        ->assertHasNoErrors();

    $monthlyGoal->refresh();

    expect($monthlyGoal->target_amount)->toBe(25050)
        ->and($monthlyGoal->month)->toBe(6)
        ->and($monthlyGoal->year)->toBe(2026);
});

it('accepts decimal target amount values and stores them in cents', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(CreateMonthlyGoal::class)
        ->set('data.target_amount', '250,95')
        ->set('data.month', '5')
        ->set('data.year', '2026')
        ->call('create')
        ->assertHasNoErrors();

    $monthlyGoal = MonthlyGoal::query()->sole();

    expect($monthlyGoal->target_amount)->toBe(25095);
});

it('accepts dot as decimal separator for target amount', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(CreateMonthlyGoal::class)
        ->set('data.target_amount', '250.95')
        ->set('data.month', '5')
        ->set('data.year', '2026')
        ->call('create')
        ->assertHasNoErrors();

    $monthlyGoal = MonthlyGoal::query()->sole();

    expect($monthlyGoal->target_amount)->toBe(25095);
});

it('accepts integer target amount values as reais and stores them in cents', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(CreateMonthlyGoal::class)
        ->set('data.target_amount', '1000')
        ->set('data.month', '5')
        ->set('data.year', '2026')
        ->call('create')
        ->assertHasNoErrors();

    $monthlyGoal = MonthlyGoal::query()->sole();

    expect($monthlyGoal->target_amount)->toBe(100000);
});

it('lists monthly goals with money formatted in reais', function (): void {
    $user = User::factory()->create();

    MonthlyGoal::factory()->create([
        'user_id' => $user->id,
        'target_amount' => 100000,
        'final_amount' => 25050,
        'month' => 5,
        'year' => 2026,
    ]);

    $this->actingAs($user);

    Livewire::test(ListMonthlyGoals::class)
        ->assertSee('1.000,00')
        ->assertSee('250,50');
});
