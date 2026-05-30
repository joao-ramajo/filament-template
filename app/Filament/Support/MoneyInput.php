<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Support\Money;
use Filament\Forms\Components\TextInput;

final class MoneyInput
{
    public static function make(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->prefix('R$')
            ->default('0,00')
            ->inputMode('decimal')
            ->placeholder('0,00')
            ->afterStateHydrated(
                fn (TextInput $component, mixed $state): mixed => $component->state(
                    Money::formatCents(is_numeric($state) ? (int) $state : null)
                )
            )
            ->dehydrateStateUsing(
                fn (mixed $state): int => Money::parseInput(is_scalar($state) ? (string) $state : null)
            );
    }
}
