<?php

declare(strict_types=1);

namespace App\Filament\Resources\Agreements\Tables;

use App\Filament\Resources\Agreements\AgreementResource;
use App\Filament\Resources\MonthlyGoals\MonthlyGoalResource;
use App\Models\Agreement;
use App\Models\Customer;
use App\Models\MonthlyGoal;
use App\Support\Money;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AgreementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('original_amount')
                    ->label('Valor original')
                    ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state))
                    ->sortable(),
                TextColumn::make('negotiated_amount')
                    ->label('Valor negociado')
                    ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state))
                    ->sortable(),
                TextColumn::make('paid_amount')
                    ->label('Valor pago')
                    ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state))
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->state(fn (Agreement $record): string => $record->status->value)
                    ->formatStateUsing(fn (mixed $state): string => AgreementResource::getStatusLabel($state))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'finished' => 'success',
                        'agreement_reached' => 'primary',
                        'no_agreement' => 'gray',
                        'negotiating' => 'warning',
                        default => 'info',
                    }),
                TextColumn::make('created_at')
                    ->label('Data de criação')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('customer_id')
                    ->label('Cliente')
                    ->options(fn (): array => Customer::query()
                        ->where('user_id', auth()->id())
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all()),
                SelectFilter::make('monthly_goal_id')
                    ->label('Meta mensal')
                    ->options(fn (): array => AgreementResource::getMonthlyGoalOptions()),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(AgreementResource::getStatusOptions()),
                Filter::make('due_date')
                    ->label('Data prevista')
                    ->form([
                        DatePicker::make('due_from')
                            ->label('De'),
                        DatePicker::make('due_until')
                            ->label('Até'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            filled($data['due_from'] ?? null),
                            fn (Builder $builder): Builder => $builder->whereDate('due_date', '>=', self::dateValue($data['due_from'] ?? null)),
                        )
                        ->when(
                            filled($data['due_until'] ?? null),
                            fn (Builder $builder): Builder => $builder->whereDate('due_date', '<=', self::dateValue($data['due_until'] ?? null)),
                        )),
                SelectFilter::make('monthly_goal_month')
                    ->label('Mês da meta')
                    ->options(MonthlyGoalResource::getMonthOptions())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $builder): Builder => $builder->whereHas(
                            'monthlyGoal',
                            fn (Builder $monthlyGoalQuery): Builder => $monthlyGoalQuery->where('month', self::integerValue($data['value'] ?? null))
                        )
                    )),
                SelectFilter::make('monthly_goal_year')
                    ->label('Ano da meta')
                    ->options(fn (): array => MonthlyGoal::query()
                        ->where('user_id', auth()->id())
                        ->orderByDesc('year')
                        ->distinct()
                        ->pluck('year', 'year')
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $builder): Builder => $builder->whereHas(
                            'monthlyGoal',
                            fn (Builder $monthlyGoalQuery): Builder => $monthlyGoalQuery->where('year', self::integerValue($data['value'] ?? null))
                        )
                    )),
            ])
            ->recordUrl(null)
            ->recordAction('view')
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()
                        ->label('Ver detalhes')
                        ->modalHeading('Detalhes do acordo')
                        ->stickyModalHeader(),
                    EditAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function dateValue(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    private static function integerValue(mixed $value): int
    {
        if (! is_scalar($value)) {
            return 0;
        }

        return (int) $value;
    }
}
