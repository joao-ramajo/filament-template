<?php

declare(strict_types=1);

namespace App\UseCases\Addresses;

use App\DTOs\ViaCepAddressData;
use App\Exceptions\ViaCepLookupException;
use Illuminate\Support\Facades\Http;

final readonly class LookupAddressByCep
{
    public function execute(string $zipCode): ViaCepAddressData
    {
        $normalizedZipCode = preg_replace('/\D+/', '', $zipCode) ?? '';
        $baseUrl = config('services.viacep.base_url');

        if (strlen($normalizedZipCode) !== 8) {
            throw new ViaCepLookupException('CEP inválido para consulta no ViaCEP.');
        }

        $response = Http::baseUrl(is_string($baseUrl) ? $baseUrl : 'https://viacep.com.br/ws')
            ->acceptJson()
            ->timeout(10)
            ->get($normalizedZipCode.'/json/');

        if ($response->failed()) {
            throw new ViaCepLookupException('Falha ao consultar o ViaCEP.');
        }

        /** @var array<string, mixed> $data */
        $data = $response->json();

        if (($data['erro'] ?? false) === true) {
            throw new ViaCepLookupException('CEP não encontrado no ViaCEP.');
        }

        return ViaCepAddressData::fromViaCep($data);
    }
}
