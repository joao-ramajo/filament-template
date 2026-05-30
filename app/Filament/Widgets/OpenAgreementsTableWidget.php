<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\Agreements\AgreementResource;
use App\Filament\Widgets\Concerns\InteractsWithSummaryFilters;
use App\Models\Agreement;
use App\Support\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class OpenAgreementsTableWidget extends TableWidget
{
    use InteractsWithPageFilters;
    use InteractsWithSummaryFilters;

    protected static bool $isLazy = false;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Acordos que precisam de atenção')
            ->description('Acordos em andamento, aguardando pagamento, parcialmente pagos ou vencidos no período selecionado.')
            ->query(
                $this->getSummaryService()->openAgreementsQueryForUser(
                    userId: (int) auth()->id(),
                    month: $this->getSelectedMonth(),
                    year: $this->getSelectedYear(),
                ),
            )
            ->columns([
                TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('negotiated_amount')
                    ->label('Negociado')
                    ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state)),

                TextColumn::make('paid_amount')
                    ->label('Pago')
                    ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state)),

                TextColumn::make('pending_amount')
                    ->label('Pendente')
                    ->state(
                        fn (Agreement $record): int => max(
                            (int) $record->negotiated_amount - (int) $record->paid_amount,
                            0
                        )
                    )
                    ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state)),

                TextColumn::make('due_date')
                    ->label('Vencimento')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('effective_status')
                    ->label('Status')
                    ->state(fn (Agreement $record): string => $this->getSummaryService()->effectiveStatus($record))
                    ->formatStateUsing(fn (?string $state): string => AgreementResource::getStatusLabel($state))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'finished' => 'success',
                        'partially_paid' => 'warning',
                        'awaiting_payment' => 'warning',
                        'overdue' => 'danger',
                        'no_agreement' => 'gray',
                        default => 'info',
                    }),
            ])
            ->filters([
                SelectFilter::make('effective_status')
                    ->label('Status')
                    ->options([
                        'initial_contact' => 'Contato inicial',
                        'negotiating' => 'Em negociação',
                        'awaiting_payment' => 'Aguardando pagamento',
                        'partially_paid' => 'Pago parcialmente',
                        'overdue' => 'Acordo vencido',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $status = $data['value'] ?? null;

                        if ($status === null || $status === '') {
                            return $query;
                        }

                        return match ($status) {
                            'initial_contact' => $query
                                ->where('status', 'initial_contact')
                                ->whereDate('due_date', '>=', now()->toDateString())
                                ->whereColumn('paid_amount', '<', 'negotiated_amount'),

                            'negotiating' => $query
                                ->where('status', 'negotiating')
                                ->whereDate('due_date', '>=', now()->toDateString())
                                ->whereColumn('paid_amount', '<', 'negotiated_amount'),

                            'awaiting_payment' => $query
                                ->where('status', 'agreement_reached')
                                ->where('paid_amount', 0)
                                ->whereDate('due_date', '>=', now()->toDateString()),

                            'partially_paid' => $query
                                ->where('status', 'agreement_reached')
                                ->where('paid_amount', '>', 0)
                                ->whereColumn('paid_amount', '<', 'negotiated_amount')
                                ->whereDate('due_date', '>=', now()->toDateString()),

                            'overdue' => $query
                                ->where(function (Builder $query): void {
                                    $query
                                        ->whereDate('due_date', '<', now()->toDateString())
                                        ->whereColumn('paid_amount', '<', 'negotiated_amount')
                                        ->whereNotIn('status', ['no_agreement', 'finished']);
                                }),

                            default => $query,
                        };
                    }),
            ])
            ->defaultSort('due_date')
            ->paginated([5, 10, 25])
            ->emptyStateHeading('Nenhum acordo que precise de atenção')
            ->emptyStateDescription('Não existem acordos em aberto, parcialmente pagos ou vencidos para o período selecionado.');
    }

    public function render(): View
    {
        $query = $this->getSummaryService()->openAgreementsQueryForUser(
            userId: (int) auth()->id(),
            month: $this->getSelectedMonth(),
            year: $this->getSelectedYear(),
        );

        if (! $query->exists()) {
            return view('filament.widgets.hidden-widget');
        }

        return parent::render();
    }
}
