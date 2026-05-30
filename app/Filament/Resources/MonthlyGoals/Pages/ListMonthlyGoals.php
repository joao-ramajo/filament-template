<?php

declare(strict_types=1);

namespace App\Filament\Resources\MonthlyGoals\Pages;

use App\Filament\Resources\MonthlyGoals\MonthlyGoalResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMonthlyGoals extends ListRecords
{
    protected static string $resource = MonthlyGoalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Cadastrar meta'),
        ];
    }
}
