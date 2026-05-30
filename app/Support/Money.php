<?php

declare(strict_types=1);

namespace App\Support;

final class Money
{
    public static function formatCents(?int $amount): string
    {
        if ($amount === null) {
            return '';
        }

        return number_format($amount / 100, 2, ',', '.');
    }

    public static function formatLabel(?int $amount): string
    {
        if ($amount === null) {
            return '-';
        }

        return 'R$ '.self::formatCents($amount);
    }

    public static function normalizeInput(string|int|float|null $value): string
    {
        $normalized = trim((string) $value);

        if ($normalized === '') {
            return '';
        }

        return self::formatCents(self::parseInput($normalized));
    }

    public static function parseInput(string|int|float|null $value): int
    {
        $normalized = trim((string) $value);

        if ($normalized === '') {
            return 0;
        }

        $normalized = str_replace(['R$', ' '], '', $normalized);
        $separatorPosition = self::detectDecimalSeparatorPosition($normalized);

        if ($separatorPosition !== null) {
            $integerPart = substr($normalized, 0, $separatorPosition);
            $decimalPart = substr($normalized, $separatorPosition + 1);

            $integerPart = preg_replace('/\D+/', '', $integerPart) ?? '';
            $decimalPart = preg_replace('/\D+/', '', $decimalPart) ?? '';
            $decimalPart = substr(str_pad($decimalPart, 2, '0'), 0, 2);

            return ((int) ($integerPart === '' ? '0' : $integerPart) * 100) + (int) $decimalPart;
        }

        $digits = preg_replace('/\D+/', '', $normalized) ?? '';

        if ($digits === '') {
            return 0;
        }

        return ((int) $digits) * 100;
    }

    private static function detectDecimalSeparatorPosition(string $value): ?int
    {
        $lastComma = strrpos($value, ',');
        $lastDot = strrpos($value, '.');
        $separatorPosition = max($lastComma === false ? -1 : $lastComma, $lastDot === false ? -1 : $lastDot);

        if ($separatorPosition < 0) {
            return null;
        }

        $decimalPart = substr($value, $separatorPosition + 1);
        $decimalDigits = preg_replace('/\D+/', '', $decimalPart) ?? '';

        if ($decimalDigits === '' || strlen($decimalDigits) > 2) {
            return null;
        }

        return $separatorPosition;
    }
}
