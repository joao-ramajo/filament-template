<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithSummaryFilters;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class NegotiationAgreementStatsOverviewWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;
    use InteractsWithSummaryFilters;

    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Fluxo de acordos';

    protected ?string $description = 'Negociação';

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
            Stat::make('Em negociação', (string) $metrics['in_negotiation'])
                ->description('Clientes que estão avaliando ou negociando a proposta')
                ->color('info')
                ->icon('heroicon-o-chat-bubble-left-right'),

            Stat::make('Acordos fechados', (string) $metrics['agreements_closed'])
                ->description('Acordos aceitos pelo cliente')
                ->color('success')
                ->icon('heroicon-o-check-badge'),

            Stat::make('Sem acordo', (string) $metrics['no_agreement'])
                ->description('Clientes que recusaram a proposta')
                ->color('danger')
                ->icon('heroicon-o-x-circle'),

            // Stat::make('Cobrança judicial', (string) $metrics['judicial_collection'])
            //     ->description('Casos que devem ser encaminhados para cobrança judicial')
            //     ->color('warning')
            //     ->icon('heroicon-o-scale'),
        ];
    }
}
