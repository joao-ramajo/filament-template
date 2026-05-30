<?php

declare(strict_types=1);

namespace App\Filament\Resources\Agreements;

use App\Enums\AgreementStatus;
use App\Filament\Resources\Agreements\Pages\CreateAgreement;
use App\Filament\Resources\Agreements\Pages\EditAgreement;
use App\Filament\Resources\Agreements\Pages\ListAgreements;
use App\Filament\Resources\Agreements\Schemas\AgreementForm;
use App\Filament\Resources\Agreements\Tables\AgreementsTable;
use App\Filament\Resources\MonthlyGoals\MonthlyGoalResource;
use App\Models\Agreement;
use App\Models\Customer;
use App\Models\MonthlyGoal;
use App\Support\Money;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AgreementResource extends Resource
{
    protected static ?string $model = Agreement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Acordos';

    protected static string|UnitEnum|null $navigationGroup = 'Gestão';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Acordo';

    protected static ?string $pluralModelLabel = 'Acordos';

    public static function form(Schema $schema): Schema
    {
        return AgreementForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AgreementsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Acordo')
                    ->description('Dados principais do acordo.')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        TextEntry::make('customer.name')
                            ->label('Cliente'),
                        TextEntry::make('monthly_goal_label')
                            ->label('Meta mensal')
                            ->state(fn (Agreement $record): string => static::getMonthlyGoalOptionLabel($record->monthlyGoal)),
                        TextEntry::make('original_amount')
                            ->label('Valor original')
                            ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state)),
                        TextEntry::make('negotiated_amount')
                            ->label('Valor negociado')
                            ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state)),
                        TextEntry::make('paid_amount')
                            ->label('Valor pago')
                            ->formatStateUsing(fn (?int $state): string => Money::formatLabel($state)),
                        TextEntry::make('status')
                            ->label('Status')
                            ->state(fn (Agreement $record): string => $record->status->value)
                            ->formatStateUsing(fn (mixed $state): string => static::getStatusLabel($state))
                            ->badge(),
                        TextEntry::make('due_date')
                            ->label('Data prevista')
                            ->date('d/m/Y'),
                        TextEntry::make('paid_at')
                            ->label('Data de pagamento')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('-'),
                        TextEntry::make('created_at')
                            ->label('Criada em')
                            ->dateTime('d/m/Y H:i'),
                        TextEntry::make('updated_at')
                            ->label('Atualizada em')
                            ->dateTime('d/m/Y H:i'),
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
            'index' => ListAgreements::route('/'),
            'create' => CreateAgreement::route('/create'),
            'edit' => EditAgreement::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function getStatusOptions(): array
    {
        return AgreementStatus::options();
    }

    /**
     * @return array<string, string>
     */
    public static function getDisplayStatusOptions(): array
    {
        return [
            ...static::getStatusOptions(),
            'awaiting_payment' => 'Aguardando pagamento',
            'partially_paid' => 'Pago parcialmente',
            'overdue' => 'Acordo vencido',
        ];
    }

    public static function getStatusLabel(mixed $status): string
    {
        $statusValue = match (true) {
            $status instanceof AgreementStatus => $status->value,
            is_string($status) => $status,
            default => '',
        };

        return static::getDisplayStatusOptions()[$statusValue] ?? $statusValue;
    }

    /**
     * @return array<int, string>
     */
    public static function getCustomerOptions(): array
    {
        $userId = auth()->id();

        if ($userId === null) {
            return [];
        }

        /** @var array<int|string, string> $customers */
        $customers = Customer::query()
            ->where('user_id', $userId)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        return collect($customers)
            ->mapWithKeys(fn (string $name, int|string $id): array => [(int) $id => $name])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function getMonthlyGoalOptions(): array
    {
        $userId = auth()->id();

        if ($userId === null) {
            return [];
        }

        return MonthlyGoal::query()
            ->where('user_id', $userId)
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get()
            ->mapWithKeys(fn (MonthlyGoal $monthlyGoal): array => [
                $monthlyGoal->id => static::getMonthlyGoalOptionLabel($monthlyGoal),
            ])
            ->all();
    }

    public static function getMonthlyGoalOptionLabel(MonthlyGoal $monthlyGoal): string
    {
        $month = MonthlyGoalResource::getMonthOptions()[$monthlyGoal->month] ?? (string) $monthlyGoal->month;

        return sprintf(
            '%s/%d - %s',
            $month,
            $monthlyGoal->year,
            Money::formatLabel($monthlyGoal->target_amount),
        );
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['customer', 'monthlyGoal']);
        $userId = auth()->id();

        if ($userId === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->whereHas('customer', fn (Builder $customerQuery): Builder => $customerQuery->where('user_id', $userId))
            ->whereHas('monthlyGoal', fn (Builder $monthlyGoalQuery): Builder => $monthlyGoalQuery->where('user_id', $userId));
    }
}
