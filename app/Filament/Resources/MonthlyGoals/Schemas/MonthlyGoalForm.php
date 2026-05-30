<?php

declare(strict_types=1);

namespace App\Filament\Resources\MonthlyGoals\Schemas;

use App\Filament\Resources\MonthlyGoals\MonthlyGoalResource;
use App\Filament\Support\MoneyInput;
use App\Models\MonthlyGoal;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class MonthlyGoalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dados da meta')
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        MoneyInput::make('target_amount', 'Valor da meta')
                            ->required(),
                        Select::make('month')
                            ->label('Mês')
                            ->options(MonthlyGoalResource::getMonthOptions())
                            ->required()
                            ->native(false),
                        TextInput::make('year')
                            ->label('Ano')
                            ->numeric()
                            ->integer()
                            ->default((string) now()->year)
                            ->required()
                            ->scopedUnique(
                                model: MonthlyGoal::class,
                                column: 'year',
                                ignoreRecord: true,
                                modifyQueryUsing: fn (Builder $query, Get $get): Builder => $query
                                    ->where('user_id', auth()->id())
                                    ->where('month', $get('month'))
                            )
                            ->validationMessages([
                                'unique' => 'Já existe uma meta cadastrada para este mês e ano.',
                            ]),
                    ]),
            ]);
    }
}
