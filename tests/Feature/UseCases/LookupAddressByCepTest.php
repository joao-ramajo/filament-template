<?php

declare(strict_types=1);

use App\DTOs\ViaCepAddressData;
use App\Exceptions\ViaCepLookupException;
use App\UseCases\Addresses\LookupAddressByCep;
use Illuminate\Support\Facades\Http;

it('returns a dto with the via cep payload', function (): void {
    Http::fake([
        'https://viacep.com.br/ws/01001000/json/' => Http::response([
            'cep' => '01001-000',
            'logradouro' => 'Praça da Sé',
            'complemento' => 'lado ímpar',
            'bairro' => 'Sé',
            'localidade' => 'São Paulo',
            'uf' => 'SP',
            'ibge' => '3550308',
            'gia' => '1004',
            'ddd' => '11',
            'siafi' => '7107',
        ]),
    ]);

    $result = app(LookupAddressByCep::class)->execute('01001-000');

    expect($result)->toBeInstanceOf(ViaCepAddressData::class)
        ->and($result->zipCode)->toBe('01001-000')
        ->and($result->street)->toBe('Praça da Sé')
        ->and($result->complement)->toBe('lado ímpar')
        ->and($result->district)->toBe('Sé')
        ->and($result->city)->toBe('São Paulo')
        ->and($result->state)->toBe('SP')
        ->and($result->ddd)->toBe('11');
});

it('throws when the cep is invalid', function (): void {
    app(LookupAddressByCep::class)->execute('123');
})->throws(ViaCepLookupException::class, 'CEP inválido');

it('throws when the via cep payload reports an unknown cep', function (): void {
    Http::fake([
        'https://viacep.com.br/ws/99999999/json/' => Http::response([
            'erro' => true,
        ]),
    ]);

    app(LookupAddressByCep::class)->execute('99999-999');
})->throws(ViaCepLookupException::class, 'CEP não encontrado');
