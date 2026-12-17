<?php

namespace App\Filament\Resources\Incomes;

use App\Filament\Resources\Expenses\Schemas\FinanceEntryForm;
use App\Filament\Resources\Expenses\Tables\FinanceEntriesTable;
use App\Filament\Resources\Incomes\Pages\ManageIncomes;
use App\Models\Income;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Income entered manually (admins only, see IncomePolicy). Created and edited in modals.
 */
class IncomeResource extends Resource
{
    protected static ?string $model = Income::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingUp;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'description';

    public static function getModelLabel(): string
    {
        return __('incomes.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('incomes.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('clinic.navigation.finance');
    }

    public static function form(Schema $schema): Schema
    {
        return FinanceEntryForm::configure($schema, Income::class, 'incomes', 'income_date');
    }

    public static function table(Table $table): Table
    {
        return FinanceEntriesTable::configure($table, Income::class, 'incomes', 'income_date');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageIncomes::route('/'),
        ];
    }
}
