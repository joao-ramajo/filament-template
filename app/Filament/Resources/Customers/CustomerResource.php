<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Schemas\CustomerForm;
use App\Filament\Resources\Customers\Tables\CustomersTable;
use App\Models\Customer;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Clientes';

    protected static string|UnitEnum|null $navigationGroup = 'Gestão';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Cliente';

    protected static ?string $pluralModelLabel = 'Clientes';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return CustomerForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CustomersTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Identificação')
                    ->description('Dados principais do cliente.')
                    ->icon(Heroicon::OutlinedIdentification)
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        TextEntry::make('name')
                            ->label('Nome'),
                        TextEntry::make('legal_name')
                            ->label('Razão social'),
                        TextEntry::make('cnpj')
                            ->label('CNPJ')
                            ->copyable(),
                        TextEntry::make('contract')
                            ->label('Contrato')
                            ->copyable()
                            ->formatStateUsing(fn (?string $state): string => filled($state) && Str::startsWith($state, ['http://', 'https://']) ? 'Abrir contrato' : (string) $state)
                            ->url(fn (?string $state): ?string => filled($state) && Str::startsWith($state, ['http://', 'https://']) ? $state : null)
                            ->openUrlInNewTab(),
                    ]),
                Section::make('Contato e acessos')
                    ->description('Canais de contato e links úteis.')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        TextEntry::make('email')
                            ->label('E-mail')
                            ->copyable(),
                        TextEntry::make('phone')
                            ->label('Telefone')
                            ->copyable(),
                        TextEntry::make('site_url')
                            ->label('Site')
                            ->url(fn (?string $state): ?string => $state)
                            ->openUrlInNewTab(),
                    ]),
                Section::make('Endereço')
                    ->description('Endereço principal do cliente.')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        TextEntry::make('address.zip_code')
                            ->label('CEP')
                            ->placeholder('-'),
                        TextEntry::make('address.state')
                            ->label('Estado')
                            ->placeholder('-'),
                        TextEntry::make('address.street')
                            ->label('Rua / Logradouro')
                            ->columnSpanFull()
                            ->placeholder('-'),
                        TextEntry::make('address.number')
                            ->label('Número')
                            ->placeholder('-'),
                        TextEntry::make('address.complement')
                            ->label('Complemento')
                            ->placeholder('-'),
                        TextEntry::make('address.district')
                            ->label('Bairro')
                            ->placeholder('-'),
                        TextEntry::make('address.city')
                            ->label('Cidade')
                            ->placeholder('-'),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'create' => CreateCustomer::route('/create'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }
}
