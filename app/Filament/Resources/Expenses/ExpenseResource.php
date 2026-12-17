<?php

namespace App\Filament\Resources\Expenses;

use App\Filament\Resources\Expenses\Pages\ManageExpenses;
use App\Filament\Resources\Expenses\Schemas\FinanceEntryForm;
use App\Filament\Resources\Expenses\Tables\FinanceEntriesTable;
use App\Models\Expense;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Clinic expenses (admins only, see ExpensePolicy). Created and edited in modals.
 */
class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'description';

    public static function getModelLabel(): string
    {
        return __('expenses.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('expenses.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('clinic.navigation.finance');
    }

    public static function form(Schema $schema): Schema
    {
        return FinanceEntryForm::configure($schema, Expense::class, 'expenses', 'expense_date');
    }

    public static function table(Table $table): Table
    {
        return FinanceEntriesTable::configure($table, Expense::class, 'expenses', 'expense_date');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageExpenses::route('/'),
        ];
    }
}
