<?php

declare(strict_types=1);

namespace App\Filament\Resources\MonthlyGoals\Tables;

use App\Filament\Resources\MonthlyGoals\MonthlyGoalResource;
use App\Models\MonthlyGoal;
use App\Support\Money;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MonthlyGoalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByDesc('year')
                ->orderByDesc('month'))
            ->columns([
                TextColumn::make('month')
                    ->label('Mês')
                    ->formatStateUsing(fn (int $state): string => MonthlyGoalResource::getMonthOptions()[$state] ?? (string) $state)
                    ->sortable(),
                TextColumn::make('year')
                    ->label('Ano')
                    ->sortable(),
                TextColumn::make('target_amount')
                    ->label('Valor da meta')
                    ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state))
                    ->sortable(),
                TextColumn::make('final_amount')
                    ->label('Valor final alcançado')
                    ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state)),
                TextColumn::make('status')
                    ->label('Status')
                    ->state(fn (MonthlyGoal $record): string => $record->closed_at === null ? 'Aberta' : 'Fechada')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Fechada' ? 'success' : 'warning'),
                TextColumn::make('closed_at')
                    ->label('Data de fechamento')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Data de criação')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('month')
                    ->label('Mês')
                    ->options(MonthlyGoalResource::getMonthOptions()),
                SelectFilter::make('year')
                    ->label('Ano')
                    ->options(fn (): array => MonthlyGoal::query()
                        ->where('user_id', auth()->id())
                        ->orderByDesc('year')
                        ->distinct()
                        ->pluck('year', 'year')
                        ->all()),
                TernaryFilter::make('status')
                    ->label('Status')
                    ->placeholder('Todas')
                    ->trueLabel('Fechadas')
                    ->falseLabel('Abertas')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('closed_at'),
                        false: fn (Builder $query): Builder => $query->whereNull('closed_at'),
                        blank: fn (Builder $query): Builder => $query
                    ),
            ])
            ->recordUrl(null)
            ->recordAction('view')
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()
                        ->label('Ver detalhes')
                        ->modalHeading('Detalhes da meta')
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
}
