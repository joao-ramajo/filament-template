<?php

declare(strict_types=1);

use App\Support\Money;

it('formats cents to brazilian currency strings', function (): void {
    expect(Money::formatCents(10000))->toBe('100,00')
        ->and(Money::formatCents(100000))->toBe('1.000,00')
        ->and(Money::formatCents(25025))->toBe('250,25')
        ->and(Money::formatCents(25050))->toBe('250,50')
        ->and(Money::formatLabel(100000))->toBe('R$ 1.000,00')
        ->and(Money::formatLabel(null))->toBe('-');
});

it('parses brazilian money inputs to cents', function (): void {
    expect(Money::parseInput('10,99'))->toBe(1099)
        ->and(Money::parseInput('10.99'))->toBe(1099)
        ->and(Money::parseInput('250,95'))->toBe(25095)
        ->and(Money::parseInput('250.95'))->toBe(25095)
        ->and(Money::parseInput('100,00'))->toBe(10000)
        ->and(Money::parseInput('100.00'))->toBe(10000)
        ->and(Money::parseInput('1000,00'))->toBe(100000)
        ->and(Money::parseInput('1.000,00'))->toBe(100000)
        ->and(Money::parseInput('10'))->toBe(1000)
        ->and(Money::parseInput('R$ 100,00'))->toBe(10000)
        ->and(Money::parseInput('100'))->toBe(10000)
        ->and(Money::parseInput('1000'))->toBe(100000)
        ->and(Money::parseInput('250,25'))->toBe(25025)
        ->and(Money::parseInput('250,50'))->toBe(25050)
        ->and(Money::parseInput(null))->toBe(0);
});

it('stores integer money input from forms as reais in cents', function (): void {
    expect(Money::parseInput('R$ 100,00'))->toBe(10000)
        ->and(Money::parseInput('100'))->toBe(10000);
});

it('normalizes money input for display without breaking brazilian decimals', function (): void {
    expect(Money::normalizeInput('250,25'))->toBe('250,25')
        ->and(Money::normalizeInput('250.25'))->toBe('250,25')
        ->and(Money::normalizeInput('10,99'))->toBe('10,99')
        ->and(Money::normalizeInput('10.99'))->toBe('10,99')
        ->and(Money::normalizeInput('250,95'))->toBe('250,95')
        ->and(Money::normalizeInput('250.95'))->toBe('250,95')
        ->and(Money::normalizeInput('100'))->toBe('100,00')
        ->and(Money::normalizeInput('100,00'))->toBe('100,00')
        ->and(Money::normalizeInput('1.000,00'))->toBe('1.000,00')
        ->and(Money::normalizeInput(''))->toBe('');
});
