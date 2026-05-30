<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithSummaryFilters;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinalizationAgreementStatsOverviewWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;
    use InteractsWithSummaryFilters;

    protected static bool $isLazy = false;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Finalização';

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $metrics = $this->getSummaryService()->agreementFlowMetricsForUser(
            userId: (int) auth()->id(),
            month: $this->getSelectedMonth(),
            year: $this->getSelectedYear(),
        );

        return [
            Stat::make('Processos finalizados', (string) $metrics['processes_finished'])
                ->description('Acordos encerrados com pagamento completo')
                ->color('success')
                ->icon('heroicon-o-flag'),
        ];
    }
}
