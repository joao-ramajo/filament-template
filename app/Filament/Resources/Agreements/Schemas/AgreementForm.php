<?php

declare(strict_types=1);

namespace App\Filament\Resources\Agreements\Schemas;

use App\Enums\AgreementStatus;
use App\Filament\Resources\Agreements\AgreementResource;
use App\Filament\Support\MoneyInput;
use App\Models\Customer;
use App\Models\MonthlyGoal;
use App\Support\Money;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class AgreementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dados do acordo')
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        Select::make('customer_id')
                            ->label('Cliente')
                            ->options(fn (): array => AgreementResource::getCustomerOptions())
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->placeholder('Selecione um cliente')
                            ->required()
                            ->rule(self::ownershipRule(Customer::class, 'Cliente inválido para o usuário autenticado.')),
                        Select::make('monthly_goal_id')
                            ->label('Meta mensal')
                            ->options(fn (): array => AgreementResource::getMonthlyGoalOptions())
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->placeholder('Selecione uma meta mensal')
                            ->required()
                            ->rule(self::ownershipRule(MonthlyGoal::class, 'Meta mensal inválida para o usuário autenticado.')),
                        MoneyInput::make('original_amount', 'Valor original')
                            ->helperText('Informe o valor original em reais.')
                            ->required(),
                        MoneyInput::make('negotiated_amount', 'Valor negociado')
                            ->helperText('Informe o valor final combinado com o cliente.')
                            ->required(),
                        MoneyInput::make('paid_amount', 'Valor pago')
                            ->default('0,00')
                            ->helperText('Use 0,00 enquanto o acordo ainda não tiver pagamento.')
                            ->required()
                            ->rule(self::paidAmountRule()),
                        Select::make('status')
                            ->label('Status')
                            ->options(AgreementResource::getStatusOptions())
                            ->default(AgreementStatus::NotContacted->value)
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                if ($state !== AgreementStatus::Finished->value) {
                                    $set('paid_at', null);
                                }
                            })
                            ->required(),
                        DatePicker::make('due_date')
                            ->label('Data prevista')
                            ->placeholder('Selecione a data prevista')
                            ->native(false)
                            ->required(),
                        DateTimePicker::make('paid_at')
                            ->label('Data de pagamento')
                            ->helperText('Preencha apenas quando o processo estiver finalizado.')
                            ->native(false)
                            ->visible(fn (?Model $record, Get $get): bool => $record instanceof Model && $get('status') === AgreementStatus::Finished->value)
                            ->dehydrated(fn (Get $get): bool => $get('status') === AgreementStatus::Finished->value),
                    ]),
            ]);
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private static function ownershipRule(string $modelClass, string $message): Closure
    {
        return fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($modelClass, $message): void {
            $userId = auth()->id();

            if ($userId === null || $value === null || $value === '') {
                return;
            }

            $recordId = is_scalar($value) ? (int) $value : 0;
            $query = match ($modelClass) {
                Customer::class => Customer::query(),
                MonthlyGoal::class => MonthlyGoal::query(),
                default => null,
            };

            if ($query === null) {
                $fail($message);

                return;
            }

            $exists = $query
                ->whereKey($recordId)
                ->where('user_id', $userId)
                ->exists();

            if (! $exists) {
                $fail($message);
            }
        };
    }

    private static function paidAmountRule(): Closure
    {
        return fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
            $paidAmount = Money::parseInput(is_scalar($value) ? (string) $value : null);
            $negotiatedAmount = Money::parseInput(is_scalar($get('negotiated_amount')) ? (string) $get('negotiated_amount') : null);

            if ($paidAmount > $negotiatedAmount) {
                $fail('O valor pago não pode ser maior que o valor negociado.');
            }
        };
    }
}
