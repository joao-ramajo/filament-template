<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Agreement;
use App\Models\MonthlyGoal;
use Illuminate\Database\Eloquent\Collection;

/**
 * @property-read Collection<int, Agreement> $openAgreements
 * @property-read Collection<int, Agreement> $overdueAgreements
 */
final readonly class MonthlySummary
{
    /**
     * @param  array<string, int>  $agreementsByStatus
     * @param  Collection<int, Agreement>  $openAgreements
     * @param  Collection<int, Agreement>  $overdueAgreements
     */
    public function __construct(
        public ?MonthlyGoal $monthlyGoal,
        public int $targetAmount,
        public int $paidAmount,
        public int $negotiatedAmount,
        public int $pendingAmount,
        public float $progressPercentage,
        public int $remainingAmount,
        public bool $isGoalExceeded,
        public int $openAgreementsCount,
        public array $agreementsByStatus,
        public Collection $openAgreements,
        public Collection $overdueAgreements,
    ) {}

    public function hasGoal(): bool
    {
        return $this->monthlyGoal instanceof MonthlyGoal;
    }
}
