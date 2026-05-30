<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers\Schemas;

use App\Exceptions\ViaCepLookupException;
use App\UseCases\Addresses\LookupAddressByCep;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Illuminate\Support\HtmlString;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dados do cliente')
                    ->columns(2)
                    ->columnSpanFull()
                    ->afterHeader([
                        Action::make('fillDevData')
                            ->label('Auto-preencher')
                            ->icon('heroicon-o-beaker')
                            ->color('gray')
                            ->visible(fn (): bool => (bool) config('app.dev_mode'))
                            ->action(function (Set $set): void {
                                $state = fake()->randomElement(['SP', 'RJ', 'MG', 'PR', 'SC', 'RS']);

                                $set('name', fake()->company());
                                $set('legal_name', fake()->company());
                                $set('cnpj', sprintf(
                                    '%02d.%03d.%03d/%04d-%02d',
                                    fake()->numberBetween(10, 99),
                                    fake()->numberBetween(100, 999),
                                    fake()->numberBetween(100, 999),
                                    fake()->numberBetween(1000, 9999),
                                    fake()->numberBetween(10, 99),
                                ));
                                $set('site_url', fake()->url());
                                $set('email', fake()->companyEmail());
                                $set('contract', fake()->url());
                                $set('phone', sprintf(
                                    '(%02d) %05d-%04d',
                                    fake()->numberBetween(11, 99),
                                    fake()->numberBetween(10000, 99999),
                                    fake()->numberBetween(1000, 9999),
                                ));

                                $set('address.zip_code', sprintf(
                                    '%05d-%03d',
                                    fake()->numberBetween(10000, 99999),
                                    fake()->numberBetween(100, 999),
                                ));
                                $set('address.state', $state);
                                $set('address.street', fake()->streetName());
                                $set('address.number', (string) fake()->buildingNumber());
                                $set('address.complement', fake()->optional()->word() ?: '');
                                $set('address.district', fake()->citySuffix());
                                $set('address.city', fake()->city());
                            }),
                    ])
                    ->components([
                        TextInput::make('name')
                            ->label('Nome')
                            ->required(),
                        TextInput::make('legal_name')
                            ->label('Razão social')
                            ->required(),
                        TextInput::make('cnpj')
                            ->label('CNPJ')
                            ->mask('99.999.999/9999-99')
                            ->required(),
                        TextInput::make('site_url')
                            ->label('Site')
                            ->url()
                            ->required(),
                        TextInput::make('email')
                            ->label('E-mail')
                            ->email()
                            ->required(),
                        TextInput::make('contract')
                            ->label('Contrato')
                            ->required(),
                        TextInput::make('phone')
                            ->label('Telefone')
                            ->tel()
                            ->mask(RawJs::make(<<<'JS'
                                $input.replace(/\D/g, '').length > 10 ? '(99) 99999-9999' : '(99) 9999-9999'
                            JS))
                            ->required(),
                    ]),
                Section::make('Endereço')
                    ->relationship('address')
                    ->description('Endereço principal do cliente.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('zip_code')
                            ->label('CEP')
                            ->mask('99999-999')
                            ->live(onBlur: true)
                            ->helperText(new HtmlString(
                                '<span class="text-sm text-gray-500" wire:loading.delay.short wire:target="data.address.zip_code">Buscando CEP...</span>'
                            ))
                            ->afterStateUpdated(function (?string $state, Set $set, LookupAddressByCep $lookupAddressByCep): void {
                                $normalizedZipCode = preg_replace('/\D+/', '', $state ?? '') ?? '';

                                if (strlen($normalizedZipCode) !== 8) {
                                    return;
                                }

                                try {
                                    $address = $lookupAddressByCep->execute($normalizedZipCode);
                                } catch (ViaCepLookupException) {
                                    return;
                                }

                                $set('street', $address->street);
                                $set('complement', $address->complement);
                                $set('district', $address->district);
                                $set('city', $address->city);
                                $set('state', $address->state);
                            })
                            ->required(),
                        TextInput::make('state')
                            ->label('Estado')
                            ->maxLength(2)
                            ->minLength(2)
                            ->extraInputAttributes([
                                'wire:loading.attr' => 'disabled',
                                'wire:target' => 'data.address.zip_code',
                            ])
                            ->required(),
                        TextInput::make('street')
                            ->label('Rua / Logradouro')
                            ->columnSpanFull()
                            ->extraInputAttributes([
                                'wire:loading.attr' => 'disabled',
                                'wire:target' => 'data.address.zip_code',
                            ])
                            ->required(),
                        TextInput::make('number')
                            ->label('Número'),
                        TextInput::make('complement')
                            ->label('Complemento')
                            ->extraInputAttributes([
                                'wire:loading.attr' => 'disabled',
                                'wire:target' => 'data.address.zip_code',
                            ]),
                        TextInput::make('district')
                            ->label('Bairro')
                            ->extraInputAttributes([
                                'wire:loading.attr' => 'disabled',
                                'wire:target' => 'data.address.zip_code',
                            ])
                            ->required(),
                        TextInput::make('city')
                            ->label('Cidade')
                            ->extraInputAttributes([
                                'wire:loading.attr' => 'disabled',
                                'wire:target' => 'data.address.zip_code',
                            ])
                            ->required(),
                    ]),
            ]);
    }
}
