<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Concerns;

use App\Services\MonthlySummary;
use App\Services\MonthlySummaryService;

trait InteractsWithSummaryFilters
{
    protected function getSelectedMonth(): int
    {
        $month = $this->pageFilters['month'] ?? now()->month;

        if (! is_scalar($month)) {
            return now()->month;
        }

        $month = (int) $month;

        if ($month < 1 || $month > 12) {
            return now()->month;
        }

        return $month;
    }

    protected function getSelectedYear(): int
    {
        $year = $this->pageFilters['year'] ?? now()->year;

        if (! is_scalar($year)) {
            return (int) now()->year;
        }

        return (int) $year;
    }

    protected function getSummary(): MonthlySummary
    {
        return app(MonthlySummaryService::class)->forUser(
            userId: (int) auth()->id(),
            month: $this->getSelectedMonth(),
            year: $this->getSelectedYear(),
        );
    }

    protected function getSummaryService(): MonthlySummaryService
    {
        return app(MonthlySummaryService::class);
    }

    protected function formatPercentage(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',').'%';
    }
}
