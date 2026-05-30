<?php

declare(strict_types=1);

namespace App\Filament\Resources\MonthlyGoals\Pages;

use App\Filament\Resources\MonthlyGoals\MonthlyGoalResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMonthlyGoal extends CreateRecord
{
    protected static string $resource = MonthlyGoalResource::class;

    public function getTitle(): string
    {
        return 'Cadastrar meta';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        /** @var string $url */
        $url = static::$resource::getUrl('index');

        return $url;
    }
}
