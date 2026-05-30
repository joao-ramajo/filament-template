<?php

declare(strict_types=1);

namespace App\Filament\Resources\MonthlyGoals\Pages;

use App\Filament\Resources\MonthlyGoals\MonthlyGoalResource;
use App\Models\MonthlyGoal;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMonthlyGoal extends EditRecord
{
    protected static string $resource = MonthlyGoalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var MonthlyGoal $record */
        $record = $this->getRecord();

        $data['user_id'] = $record->user_id;

        return $data;
    }
}
