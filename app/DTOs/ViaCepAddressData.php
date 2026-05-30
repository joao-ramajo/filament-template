<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class ViaCepAddressData
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $zipCode,
        public string $street,
        public string $complement,
        public string $district,
        public string $city,
        public string $state,
        public ?string $ibge,
        public ?string $gia,
        public ?string $ddd,
        public ?string $siafi,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromViaCep(array $data): self
    {
        return new self(
            zipCode: self::stringValue($data['cep'] ?? null),
            street: self::stringValue($data['logradouro'] ?? null),
            complement: self::stringValue($data['complemento'] ?? null),
            district: self::stringValue($data['bairro'] ?? null),
            city: self::stringValue($data['localidade'] ?? null),
            state: self::stringValue($data['uf'] ?? null),
            ibge: self::nullableStringValue($data['ibge'] ?? null),
            gia: self::nullableStringValue($data['gia'] ?? null),
            ddd: self::nullableStringValue($data['ddd'] ?? null),
            siafi: self::nullableStringValue($data['siafi'] ?? null),
            raw: $data,
        );
    }

    private static function stringValue(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private static function nullableStringValue(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $stringValue = (string) $value;

        return $stringValue !== '' ? $stringValue : null;
    }
}
