<?php

namespace App\Filament\Resources\Incomes\Pages;

use App\Filament\Resources\Expenses\Tables\FinanceEntriesTable;
use App\Filament\Resources\Incomes\IncomeResource;
use App\Models\Expense;
use App\Models\Income;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageIncomes extends ManageRecords
{
    protected static string $resource = IncomeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->using(fn (array $data): Expense|Income => FinanceEntriesTable::save(null, $data, Income::class)),
        ];
    }
}
