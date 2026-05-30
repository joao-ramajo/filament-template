<?php

declare(strict_types=1);

namespace App\Filament\Resources\MonthlyGoals;

use App\Filament\Resources\Agreements\AgreementResource;
use App\Filament\Resources\MonthlyGoals\Pages\CreateMonthlyGoal;
use App\Filament\Resources\MonthlyGoals\Pages\EditMonthlyGoal;
use App\Filament\Resources\MonthlyGoals\Pages\ListMonthlyGoals;
use App\Filament\Resources\MonthlyGoals\Schemas\MonthlyGoalForm;
use App\Filament\Resources\MonthlyGoals\Tables\MonthlyGoalsTable;
use App\Models\MonthlyGoal;
use App\Support\Money;
use BackedEnum;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MonthlyGoalResource extends Resource
{
    protected static ?string $model = MonthlyGoal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Metas';

    protected static string|UnitEnum|null $navigationGroup = 'Gestão';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Meta';

    protected static ?string $pluralModelLabel = 'Metas';

    public static function form(Schema $schema): Schema
    {
        return MonthlyGoalForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MonthlyGoalsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Meta mensal')
                    ->description('Dados principais da meta mensal.')
                    ->icon(Heroicon::OutlinedChartBar)
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        TextEntry::make('month')
                            ->label('Mês')
                            ->formatStateUsing(fn (int $state): string => static::getMonthOptions()[$state] ?? (string) $state),

                        TextEntry::make('year')
                            ->label('Ano'),

                        TextEntry::make('target_amount')
                            ->label('Valor da meta')
                            ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state)),

                        TextEntry::make('current_achieved_amount')
                            ->label('Valor alcançado até o momento')
                            ->state(fn (MonthlyGoal $record): int => self::sumPaidAmount($record))
                            ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state))
                            ->visible(fn (MonthlyGoal $record): bool => $record->closed_at === null),

                        TextEntry::make('final_amount')
                            ->label('Valor final alcançado')
                            ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state))
                            ->visible(fn (MonthlyGoal $record): bool => $record->closed_at !== null),

                        TextEntry::make('status')
                            ->label('Status')
                            ->state(fn (MonthlyGoal $record): string => $record->closed_at === null ? 'Aberta' : 'Fechada')
                            ->badge()
                            ->color(fn (string $state): string => $state === 'Fechada' ? 'success' : 'warning'),

                        TextEntry::make('closed_at')
                            ->label('Fechada em')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('-'),

                        TextEntry::make('created_at')
                            ->label('Criada em')
                            ->dateTime('d/m/Y H:i'),

                        TextEntry::make('updated_at')
                            ->label('Atualizada em')
                            ->dateTime('d/m/Y H:i'),
                    ]),
                Section::make('Acordos relacionados')
                    ->description('Acordos vinculados a esta meta mensal.')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->columnSpanFull()
                    ->components([
                        RepeatableEntry::make('agreements')
                            ->label('')
                            ->state(fn (MonthlyGoal $record) => $record->agreements()->with('customer')->latest()->get())
                            ->placeholder('Nenhum acordo vinculado a esta meta.')
                            ->contained(false)
                            ->table([
                                TableColumn::make('Cliente'),
                                TableColumn::make('Valor original'),
                                TableColumn::make('Valor negociado'),
                                TableColumn::make('Valor pago'),
                                TableColumn::make('Status'),
                                TableColumn::make('Vencimento'),
                            ])
                            ->schema([
                                TextEntry::make('customer.name')
                                    ->placeholder('-'),
                                TextEntry::make('original_amount')
                                    ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state)),
                                TextEntry::make('negotiated_amount')
                                    ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state)),
                                TextEntry::make('paid_amount')
                                    ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state)),
                                TextEntry::make('status')
                                    ->formatStateUsing(fn (mixed $state): string => AgreementResource::getStatusLabel($state))
                                    ->badge(),
                                TextEntry::make('due_date')
                                    ->date('d/m/Y')
                                    ->placeholder('-'),
                            ]),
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
            'index' => ListMonthlyGoals::route('/'),
            'create' => CreateMonthlyGoal::route('/create'),
            'edit' => EditMonthlyGoal::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function getMonthOptions(): array
    {
        return [
            1 => 'Janeiro',
            2 => 'Fevereiro',
            3 => 'Março',
            4 => 'Abril',
            5 => 'Maio',
            6 => 'Junho',
            7 => 'Julho',
            8 => 'Agosto',
            9 => 'Setembro',
            10 => 'Outubro',
            11 => 'Novembro',
            12 => 'Dezembro',
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['agreements.customer']);
        $userId = auth()->id();

        if ($userId === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('user_id', $userId);
    }

    private static function sumPaidAmount(MonthlyGoal $record): int
    {
        $sum = $record->agreements->sum('paid_amount');

        if (! is_scalar($sum)) {
            return 0;
        }

        return (int) $sum;
    }
}
