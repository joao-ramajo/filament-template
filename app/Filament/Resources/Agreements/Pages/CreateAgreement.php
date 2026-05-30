<?php

declare(strict_types=1);

namespace App\Filament\Resources\Agreements\Pages;

use App\Filament\Resources\Agreements\AgreementResource;
use App\Models\Customer;
use App\Models\MonthlyGoal;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateAgreement extends CreateRecord
{
    protected static string $resource = AgreementResource::class;

    public function getTitle(): string
    {
        return 'Cadastrar acordo';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->guardOwnership($data);
        $this->guardPaidAmount($data);

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        /** @var string $url */
        $url = static::$resource::getUrl('index');

        return $url;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function guardOwnership(array $data): void
    {
        $userId = auth()->id();
        $customerId = $this->integerValue($data['customer_id'] ?? null);
        $monthlyGoalId = $this->integerValue($data['monthly_goal_id'] ?? null);

        $customerBelongsToUser = Customer::query()
            ->whereKey($customerId)
            ->where('user_id', $userId)
            ->exists();

        $monthlyGoalBelongsToUser = MonthlyGoal::query()
            ->whereKey($monthlyGoalId)
            ->where('user_id', $userId)
            ->exists();

        if ($customerBelongsToUser && $monthlyGoalBelongsToUser) {
            return;
        }

        throw ValidationException::withMessages([
            'data.customer_id' => 'Selecione um cliente válido do usuário autenticado.',
            'data.monthly_goal_id' => 'Selecione uma meta mensal válida do usuário autenticado.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function guardPaidAmount(array $data): void
    {
        $paidAmount = $this->integerValue($data['paid_amount'] ?? null);
        $negotiatedAmount = $this->integerValue($data['negotiated_amount'] ?? null);

        if ($paidAmount <= $negotiatedAmount) {
            return;
        }

        throw ValidationException::withMessages([
            'data.paid_amount' => 'O valor pago não pode ser maior que o valor negociado.',
        ]);
    }

    private function integerValue(mixed $value): int
    {
        if (! is_scalar($value)) {
            return 0;
        }

        return (int) $value;
    }
}
