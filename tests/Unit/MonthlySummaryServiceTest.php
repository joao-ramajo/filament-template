<?php

declare(strict_types=1);

use App\Models\Agreement;
use App\Models\Customer;
use App\Models\MonthlyGoal;
use App\Models\User;
use App\Services\MonthlySummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('calculates the monthly summary metrics for the selected goal', function (): void {
    $service = app(MonthlySummaryService::class);
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $monthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $user->id,
        'target_amount' => 100000,
        'month' => 5,
        'year' => 2026,
    ]);
    $otherMonthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $otherUser->id,
        'target_amount' => 999999,
        'month' => 5,
        'year' => 2026,
    ]);

    $customer = Customer::factory()->create(['user_id' => $user->id]);
    $otherCustomer = Customer::factory()->create(['user_id' => $otherUser->id]);

    $initialContactAgreement = Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 30000,
        'negotiated_amount' => 30000,
        'paid_amount' => 0,
        'status' => 'initial_contact',
        'due_date' => today()->addDays(5)->toDateString(),
        'paid_at' => null,
    ]);

    $partialAgreement = Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 20000,
        'negotiated_amount' => 20000,
        'paid_amount' => 5000,
        'status' => 'agreement_reached',
        'due_date' => today()->addDays(3)->toDateString(),
        'paid_at' => null,
    ]);

    $overdueAgreement = Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 40000,
        'negotiated_amount' => 40000,
        'paid_amount' => 10000,
        'status' => 'agreement_reached',
        'due_date' => today()->subDays(2)->toDateString(),
        'paid_at' => null,
    ]);

    $paidAgreement = Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 25000,
        'negotiated_amount' => 25000,
        'paid_amount' => 25000,
        'status' => 'finished',
        'due_date' => today()->subDay()->toDateString(),
        'paid_at' => now(),
    ]);

    Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 10000,
        'negotiated_amount' => 10000,
        'paid_amount' => 0,
        'status' => 'no_agreement',
        'due_date' => today()->subDays(4)->toDateString(),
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

    $summary = $service->forUser($user->id, 5, 2026);

    expect($summary->monthlyGoal?->is($monthlyGoal))->toBeTrue()
        ->and($summary->targetAmount)->toBe(100000)
        ->and($summary->paidAmount)->toBe(40000)
        ->and($summary->negotiatedAmount)->toBe(125000)
        ->and($summary->pendingAmount)->toBe(75000)
        ->and($summary->progressPercentage)->toBe(40.0)
        ->and($summary->remainingAmount)->toBe(60000)
        ->and($summary->isGoalExceeded)->toBeFalse()
        ->and($summary->openAgreementsCount)->toBe(3)
        ->and($summary->agreementsByStatus)->toBe([
            'not_contacted' => 0,
            'initial_contact' => 1,
            'negotiating' => 0,
            'agreement_reached' => 0,
            'no_agreement' => 1,
            'finished' => 1,
            'awaiting_payment' => 0,
            'partially_paid' => 1,
            'overdue' => 1,
        ])
        ->and($summary->openAgreements->modelKeys())->toBe([
            $overdueAgreement->id,
            $partialAgreement->id,
            $initialContactAgreement->id,
        ])
        ->and($summary->overdueAgreements->modelKeys())->toBe([
            $overdueAgreement->id,
        ]);
});

it('returns an empty summary when there is no goal for the selected period', function (): void {
    $service = app(MonthlySummaryService::class);
    $user = User::factory()->create();

    $summary = $service->forUser($user->id, 5, 2026);

    expect($summary->hasGoal())->toBeFalse()
        ->and($summary->targetAmount)->toBe(0)
        ->and($summary->paidAmount)->toBe(0)
        ->and($summary->negotiatedAmount)->toBe(0)
        ->and($summary->pendingAmount)->toBe(0)
        ->and($summary->progressPercentage)->toBe(0.0)
        ->and($summary->remainingAmount)->toBe(0)
        ->and($summary->openAgreementsCount)->toBe(0)
        ->and($summary->agreementsByStatus)->toBe([
            'not_contacted' => 0,
            'initial_contact' => 0,
            'negotiating' => 0,
            'agreement_reached' => 0,
            'no_agreement' => 0,
            'finished' => 0,
            'awaiting_payment' => 0,
            'partially_paid' => 0,
            'overdue' => 0,
        ])
        ->and($summary->openAgreements)->toHaveCount(0)
        ->and($summary->overdueAgreements)->toHaveCount(0);
});

it('calculates the agreement flow metrics for the selected goal and authenticated user scope', function (): void {
    $service = app(MonthlySummaryService::class);
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $monthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $user->id,
        'target_amount' => 100000,
        'month' => 5,
        'year' => 2026,
    ]);
    $otherMonthGoal = MonthlyGoal::factory()->create([
        'user_id' => $user->id,
        'target_amount' => 100000,
        'month' => 6,
        'year' => 2026,
    ]);
    $otherUserMonthlyGoal = MonthlyGoal::factory()->create([
        'user_id' => $otherUser->id,
        'target_amount' => 100000,
        'month' => 5,
        'year' => 2026,
    ]);

    $customer = Customer::factory()->create(['user_id' => $user->id]);
    $otherMonthCustomer = Customer::factory()->create(['user_id' => $user->id]);
    $otherUserCustomer = Customer::factory()->create(['user_id' => $otherUser->id]);

    Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 10000,
        'negotiated_amount' => 10000,
        'paid_amount' => 0,
        'status' => 'negotiating',
        'due_date' => today()->addDay()->toDateString(),
        'paid_at' => null,
    ]);

    Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 20000,
        'negotiated_amount' => 20000,
        'paid_amount' => 0,
        'status' => 'agreement_reached',
        'due_date' => today()->addDays(2)->toDateString(),
        'paid_at' => null,
    ]);

    Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 30000,
        'negotiated_amount' => 30000,
        'paid_amount' => 15000,
        'status' => 'agreement_reached',
        'due_date' => today()->addDays(3)->toDateString(),
        'paid_at' => null,
    ]);

    Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 40000,
        'negotiated_amount' => 40000,
        'paid_amount' => 40000,
        'status' => 'agreement_reached',
        'due_date' => today()->addDays(4)->toDateString(),
        'paid_at' => now(),
    ]);

    Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 50000,
        'negotiated_amount' => 50000,
        'paid_amount' => 50000,
        'status' => 'finished',
        'due_date' => today()->toDateString(),
        'paid_at' => now(),
    ]);

    Agreement::query()->create([
        'customer_id' => $customer->id,
        'monthly_goal_id' => $monthlyGoal->id,
        'original_amount' => 60000,
        'negotiated_amount' => 60000,
        'paid_amount' => 0,
        'status' => 'no_agreement',
        'due_date' => today()->addDays(5)->toDateString(),
        'paid_at' => null,
    ]);

    Agreement::query()->create([
        'customer_id' => $otherMonthCustomer->id,
        'monthly_goal_id' => $otherMonthGoal->id,
        'original_amount' => 99999,
        'negotiated_amount' => 99999,
        'paid_amount' => 99999,
        'status' => 'finished',
        'due_date' => today()->toDateString(),
        'paid_at' => now(),
    ]);

    Agreement::query()->create([
        'customer_id' => $otherUserCustomer->id,
        'monthly_goal_id' => $otherUserMonthlyGoal->id,
        'original_amount' => 88888,
        'negotiated_amount' => 88888,
        'paid_amount' => 88888,
        'status' => 'finished',
        'due_date' => today()->toDateString(),
        'paid_at' => now(),
    ]);

    $metrics = $service->agreementFlowMetricsForUser($user->id, 5, 2026);

    expect($metrics)->toBe([
        'in_negotiation' => 1,
        'agreements_closed' => 4,
        'no_agreement' => 1,
        'judicial_collection' => 1,
        'awaiting_payment' => 1,
        'partially_paid' => 1,
        'agreements_paid' => 2,
        'processes_finished' => 1,
    ]);
});
