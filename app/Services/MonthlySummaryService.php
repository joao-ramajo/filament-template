<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\MonthlyGoal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class MonthlySummaryService
{
    /**
     * @return array<string, int>
     */
    public function agreementFlowMetricsForUser(int $userId, int $month, int $year): array
    {
        if ($userId <= 0) {
            return $this->emptyAgreementFlowMetrics();
        }

        $monthlyGoal = $this->findMonthlyGoal($userId, $month, $year);

        if (! $monthlyGoal instanceof MonthlyGoal) {
            return $this->emptyAgreementFlowMetrics();
        }

        $baseQuery = Agreement::query()->where('monthly_goal_id', $monthlyGoal->id);

        return [
            'in_negotiation' => (clone $baseQuery)
                ->where('status', AgreementStatus::Negotiating->value)
                ->count(),
            'agreements_closed' => (clone $baseQuery)
                ->whereIn('status', [
                    AgreementStatus::AgreementReached->value,
                    AgreementStatus::Finished->value,
                ])
                ->count(),
            'no_agreement' => (clone $baseQuery)
                ->where('status', AgreementStatus::NoAgreement->value)
                ->count(),
            'judicial_collection' => (clone $baseQuery)
                ->where('status', AgreementStatus::NoAgreement->value)
                ->count(),
            'awaiting_payment' => (clone $baseQuery)
                ->where('status', AgreementStatus::AgreementReached->value)
                ->where('paid_amount', 0)
                ->count(),
            'partially_paid' => (clone $baseQuery)
                ->where('status', AgreementStatus::AgreementReached->value)
                ->where('paid_amount', '>', 0)
                ->whereColumn('paid_amount', '<', 'negotiated_amount')
                ->count(),
            'agreements_paid' => (clone $baseQuery)
                ->where(function (Builder $query): void {
                    $query
                        ->where('status', AgreementStatus::Finished->value);
                    // ->orWhereColumn('paid_amount', '>=', 'negotiated_amount');
                })
                ->count(),
            'processes_finished' => (clone $baseQuery)
                ->where('status', AgreementStatus::Finished->value)
                ->count(),
        ];
    }

    public function forUser(int $userId, int $month, int $year): MonthlySummary
    {
        if ($userId <= 0) {
            return $this->emptySummary();
        }

        $monthlyGoal = $this->findMonthlyGoal($userId, $month, $year);

        if (! $monthlyGoal instanceof MonthlyGoal) {
            return $this->emptySummary();
        }

        /** @var Collection<int, Agreement> $agreements */
        $agreements = $monthlyGoal->agreements()
            ->with('customer')
            ->orderBy('due_date')
            ->get();

        $targetAmount = (int) $monthlyGoal->target_amount;
        $paidAmount = $this->sumIntegerField($agreements, 'paid_amount');
        $negotiatedAmount = $this->sumIntegerField($agreements, 'negotiated_amount');
        $pendingAmount = $agreements
            ->filter(fn (Agreement $agreement): bool => $this->effectiveStatus($agreement) !== AgreementStatus::NoAgreement->value && $this->effectiveStatus($agreement) !== AgreementStatus::Finished->value)
            ->sum(fn (Agreement $agreement): int => max((int) $agreement->negotiated_amount - (int) $agreement->paid_amount, 0));

        $overdueAgreements = $agreements
            ->filter(fn (Agreement $agreement): bool => $this->effectiveStatus($agreement) === 'overdue')
            ->sortBy('due_date')
            ->values();

        $openAgreements = $agreements
            ->filter(fn (Agreement $agreement): bool => in_array($this->effectiveStatus($agreement), [
                AgreementStatus::InitialContact->value,
                AgreementStatus::Negotiating->value,
                'awaiting_payment',
                'partially_paid',
                'overdue',
            ], true))
            ->sortBy(fn (Agreement $agreement): string => sprintf(
                '%d_%s',
                $this->effectiveStatus($agreement) === 'overdue' ? 0 : 1,
                $agreement->due_date->format('Y-m-d'),
            ))
            ->values();

        $progressPercentage = $targetAmount > 0
            ? round(($paidAmount / $targetAmount) * 100, 2)
            : 0.0;

        $remainingAmount = $targetAmount - $paidAmount;

        return new MonthlySummary(
            monthlyGoal: $monthlyGoal,
            targetAmount: $targetAmount,
            paidAmount: $paidAmount,
            negotiatedAmount: $negotiatedAmount,
            pendingAmount: (int) $pendingAmount,
            progressPercentage: $progressPercentage,
            remainingAmount: $remainingAmount,
            isGoalExceeded: $remainingAmount < 0,
            openAgreementsCount: $openAgreements->count(),
            agreementsByStatus: $this->statusCounts($agreements),
            openAgreements: $openAgreements,
            overdueAgreements: $overdueAgreements,
        );
    }

    /**
     * @return Builder<Agreement>
     */
    public function openAgreementsQueryForUser(int $userId, int $month, int $year): Builder
    {
        $monthlyGoal = $this->findMonthlyGoal($userId, $month, $year);

        if (! $monthlyGoal instanceof MonthlyGoal) {
            return Agreement::query()->whereRaw('1 = 0');
        }

        $today = today()->toDateString();

        return Agreement::query()
            ->with('customer')
            ->where('monthly_goal_id', $monthlyGoal->id)
            ->where('status', '!=', AgreementStatus::NoAgreement->value)
            ->whereColumn('paid_amount', '<', 'negotiated_amount')
            ->orderByRaw(
                'case when due_date < ? and paid_amount < negotiated_amount and status not in (?, ?) then 0 else 1 end',
                [$today, AgreementStatus::NoAgreement->value, AgreementStatus::Finished->value],
            )
            ->orderBy('due_date');
    }

    /**
     * @return Builder<Agreement>
     */
    public function overdueAgreementsQueryForUser(int $userId, int $month, int $year): Builder
    {
        $monthlyGoal = $this->findMonthlyGoal($userId, $month, $year);

        if (! $monthlyGoal instanceof MonthlyGoal) {
            return Agreement::query()->whereRaw('1 = 0');
        }

        return Agreement::query()
            ->with('customer')
            ->where('monthly_goal_id', $monthlyGoal->id)
            ->whereNotIn('status', [AgreementStatus::NoAgreement->value, AgreementStatus::Finished->value])
            ->whereColumn('paid_amount', '<', 'negotiated_amount')
            ->whereDate('due_date', '<', today()->toDateString())
            ->orderBy('due_date');
    }

    public function effectiveStatus(Agreement $agreement): string
    {
        if ($agreement->status === AgreementStatus::NoAgreement) {
            return AgreementStatus::NoAgreement->value;
        }

        if (
            $agreement->status === AgreementStatus::Finished
            || (
                (int) $agreement->paid_amount >= (int) $agreement->negotiated_amount
                && $agreement->paid_at !== null
            )
        ) {
            return AgreementStatus::Finished->value;
        }

        if (
            $agreement->due_date->isBefore(today())
            && (int) $agreement->paid_amount < (int) $agreement->negotiated_amount
        ) {
            return 'overdue';
        }

        if (
            $agreement->status === AgreementStatus::AgreementReached
            && (int) $agreement->paid_amount > 0
            && (int) $agreement->paid_amount < (int) $agreement->negotiated_amount
        ) {
            return 'partially_paid';
        }

        if (
            $agreement->status === AgreementStatus::AgreementReached
            && (int) $agreement->paid_amount === 0
        ) {
            return 'awaiting_payment';
        }

        return $agreement->status->value;
    }

    private function findMonthlyGoal(int $userId, int $month, int $year): ?MonthlyGoal
    {
        return MonthlyGoal::query()
            ->where('user_id', $userId)
            ->where('month', $month)
            ->where('year', $year)
            ->first();
    }

    /**
     * @param  Collection<int, Agreement>  $agreements
     * @return array<string, int>
     */
    private function statusCounts(Collection $agreements): array
    {
        $counts = [
            AgreementStatus::NotContacted->value => 0,
            AgreementStatus::InitialContact->value => 0,
            AgreementStatus::Negotiating->value => 0,
            AgreementStatus::AgreementReached->value => 0,
            AgreementStatus::NoAgreement->value => 0,
            AgreementStatus::Finished->value => 0,
            'awaiting_payment' => 0,
            'partially_paid' => 0,
            'overdue' => 0,
        ];

        foreach ($agreements as $agreement) {
            $counts[$this->effectiveStatus($agreement)]++;
        }

        return $counts;
    }

    /**
     * @param  Collection<int, Agreement>  $agreements
     */
    private function sumIntegerField(Collection $agreements, string $field): int
    {
        $sum = $agreements->sum($field);

        if (! is_scalar($sum)) {
            return 0;
        }

        return (int) $sum;
    }

    private function emptySummary(): MonthlySummary
    {
        /** @var Collection<int, Agreement> $emptyAgreements */
        $emptyAgreements = new Collection;

        return new MonthlySummary(
            monthlyGoal: null,
            targetAmount: 0,
            paidAmount: 0,
            negotiatedAmount: 0,
            pendingAmount: 0,
            progressPercentage: 0.0,
            remainingAmount: 0,
            isGoalExceeded: false,
            openAgreementsCount: 0,
            agreementsByStatus: [
                AgreementStatus::NotContacted->value => 0,
                AgreementStatus::InitialContact->value => 0,
                AgreementStatus::Negotiating->value => 0,
                AgreementStatus::AgreementReached->value => 0,
                AgreementStatus::NoAgreement->value => 0,
                AgreementStatus::Finished->value => 0,
                'awaiting_payment' => 0,
                'partially_paid' => 0,
                'overdue' => 0,
            ],
            openAgreements: $emptyAgreements,
            overdueAgreements: $emptyAgreements,
        );
    }

    /**
     * @return array<string, int>
     */
    private function emptyAgreementFlowMetrics(): array
    {
        return [
            'in_negotiation' => 0,
            'agreements_closed' => 0,
            'no_agreement' => 0,
            'judicial_collection' => 0,
            'awaiting_payment' => 0,
            'partially_paid' => 0,
            'agreements_paid' => 0,
            'processes_finished' => 0,
        ];
    }
}
