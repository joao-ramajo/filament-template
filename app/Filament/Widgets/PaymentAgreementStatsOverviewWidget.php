<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithSummaryFilters;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PaymentAgreementStatsOverviewWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;
    use InteractsWithSummaryFilters;

    protected static bool $isLazy = false;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Pagamento';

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
            Stat::make('Aguardando pagamento', (string) $metrics['awaiting_payment'])
                ->description('Acordos aceitos sem pagamento registrado')
                ->color('warning')
                ->icon('heroicon-o-clock'),

            Stat::make('Pagos parcialmente', (string) $metrics['partially_paid'])
                ->description('Acordos com pagamento parcial registrado')
                ->color('info')
                ->icon('heroicon-o-credit-card'),

            Stat::make('Acordos pagos', (string) $metrics['agreements_paid'])
                ->description('Acordos quitados integralmente')
                ->color('success')
                ->icon('heroicon-o-banknotes'),
        ];
    }
}
