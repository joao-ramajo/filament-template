<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithSummaryFilters;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

class AgreementFlowStatsWidget extends Widget
{
    use InteractsWithPageFilters;
    use InteractsWithSummaryFilters;

    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.agreement-flow-stats-widget';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $metrics = $this->getSummaryService()->agreementFlowMetricsForUser(
            userId: (int) auth()->id(),
            month: $this->getSelectedMonth(),
            year: $this->getSelectedYear(),
        );

        return [
            'groups' => [
                [
                    'title' => 'Negociação',
                    'stats' => [
                        $this->makeStat(
                            label: 'Em negociação',
                            count: $metrics['in_negotiation'],
                            description: 'Clientes que estão avaliando ou negociando a proposta',
                            color: 'info',
                        ),
                        $this->makeStat(
                            label: 'Acordos fechados',
                            count: $metrics['agreements_closed'],
                            description: 'Acordos aceitos pelo cliente',
                            color: 'success',
                        ),
                        $this->makeStat(
                            label: 'Sem acordo',
                            count: $metrics['no_agreement'],
                            description: 'Clientes que recusaram a proposta',
                            color: 'danger',
                        ),
                        // $this->makeStat(
                        //     label: 'Cobrança judicial',
                        //     count: $metrics['judicial_collection'],
                        //     description: 'Casos que devem ser encaminhados para cobrança judicial',
                        //     color: 'warning',
                        // ),
                    ],
                ],
                [
                    'title' => 'Pagamento',
                    'stats' => [
                        $this->makeStat(
                            label: 'Aguardando pagamento',
                            count: $metrics['awaiting_payment'],
                            description: 'Acordos aceitos sem pagamento registrado',
                            color: 'warning',
                        ),
                        $this->makeStat(
                            label: 'Pagos parcialmente',
                            count: $metrics['partially_paid'],
                            description: 'Acordos com pagamento parcial registrado',
                            color: 'info',
                        ),
                        $this->makeStat(
                            label: 'Acordos pagos',
                            count: $metrics['agreements_paid'],
                            description: 'Acordos quitados integralmente',
                            color: 'success',
                        ),
                    ],
                ],
                [
                    'title' => 'Finalização',
                    'stats' => [
                        $this->makeStat(
                            label: 'Processos finalizados',
                            count: $metrics['processes_finished'],
                            description: 'Acordos encerrados com pagamento completo',
                            color: 'success',
                        ),
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array{label: string, count: int, description: string, color: string}
     */
    private function makeStat(string $label, int $count, string $description, string $color): array
    {
        return [
            'label' => $label,
            'count' => $count,
            'description' => $description,
            'color' => $color,
        ];
    }
}
