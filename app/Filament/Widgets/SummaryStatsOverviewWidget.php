<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithSummaryFilters;
use App\Support\Money;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SummaryStatsOverviewWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;
    use InteractsWithSummaryFilters;

    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $summary = $this->getSummary();

        return [
            Stat::make('Meta do Mês', Money::formatLabel($summary->targetAmount))
                ->description('Valor definido como objetivo para o mês')
                ->color('primary')
                ->icon('heroicon-o-banknotes'),

            Stat::make('Valor Recebido', Money::formatLabel($summary->paidAmount))
                ->description('Valor já recebido no mês')
                ->color('success')
                ->icon('heroicon-o-check-circle'),

            Stat::make('Valor em aberto', Money::formatLabel($summary->pendingAmount))
                ->description('Valor ainda em negociação ou aguardando pagamento')
                ->color('warning')
                ->icon('heroicon-o-clock'),

            Stat::make('Progresso', $this->formatPercentage($summary->progressPercentage))
                ->description('Progresso da meta mensal')
                ->color($summary->progressPercentage >= 100 ? 'success' : 'info')
                ->icon('heroicon-o-chart-bar'),
        ];
    }

    private function formatPercentage(float|int $percentage): string
    {
        return number_format((float) $percentage, 0, ',', '.').'%';
    }
}
