<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Finance\DailyClosingTable;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * End-of-day closing per doctor (reception and admins).
 */
class DailyClosing extends BaseDashboard
{
    use HasFiltersForm;

    protected static string $routePath = 'finance/daily-closing';

    protected static ?int $navigationSort = 0;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->managesFrontDesk();
    }

    public static function getNavigationGroup(): string
    {
        return __('clinic.navigation.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('finance.daily_closing');
    }

    public function getTitle(): string
    {
        return __('finance.daily_closing');
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('date')
                ->label(__('finance.filters.date'))
                ->native(false)
                ->maxDate(today())
                ->default(today()->toDateString()),
        ]);
    }

    public function getWidgets(): array
    {
        return [
            DailyClosingTable::class,
        ];
    }
}
