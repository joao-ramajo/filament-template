<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\MonthlyGoals\MonthlyGoalResource;
use App\Filament\Widgets\FinalizationAgreementStatsOverviewWidget;
use App\Filament\Widgets\NegotiationAgreementStatsOverviewWidget;
use App\Filament\Widgets\OpenAgreementsTableWidget;
use App\Filament\Widgets\PaymentAgreementStatsOverviewWidget;
use App\Filament\Widgets\SummaryStatsOverviewWidget;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Dashboard\Actions\FilterAction;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersAction;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;
use Filament\Widgets\WidgetConfiguration;
use UnitEnum;

class Dashboard extends BaseDashboard
{
    use HasFiltersAction;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $navigationLabel = 'Resumo';

    protected static string|UnitEnum|null $navigationGroup = 'Gestão';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Resumo';

    protected ?string $heading = 'Resumo';

    protected ?string $subheading = 'Acompanhe sua meta mensal, valores pagos e acordos que precisam de atenção.';

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->filtersAction(),
        ];
    }

    public function filtersAction(): Action
    {
        return FilterAction::make()
            ->label('Filtrar período')
            ->icon(Heroicon::OutlinedFunnel)
            ->modalHeading('Filtrar resumo')
            ->modalDescription('Selecione o mês e o ano que deseja analisar.')
            ->form([
                Select::make('month')
                    ->label('Mês')
                    ->options(MonthlyGoalResource::getMonthOptions())
                    ->default(now()->month)
                    ->native(false)
                    ->required(),

                TextInput::make('year')
                    ->label('Ano')
                    ->default((string) now()->year)
                    ->numeric()
                    ->integer()
                    ->required(),
            ]);
    }

    /**
     * @return array<class-string<Widget> | WidgetConfiguration>
     */
    public function getWidgets(): array
    {
        return [
            SummaryStatsOverviewWidget::class,
            NegotiationAgreementStatsOverviewWidget::class,
            PaymentAgreementStatsOverviewWidget::class,
            FinalizationAgreementStatsOverviewWidget::class,
            OpenAgreementsTableWidget::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 12;
    }
}
