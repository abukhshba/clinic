<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Finance\DailyRevenue;
use App\Filament\Widgets\Finance\ExpensesByCategory;
use App\Filament\Widgets\Finance\FinanceSummaryStats;
use App\Filament\Widgets\Finance\MonthlyRevenue;
use App\Filament\Widgets\Finance\RevenueByDoctor;
use App\Filament\Widgets\Finance\RevenueByPaymentMethod;
use App\Filament\Widgets\Finance\RevenueByService;
use App\Models\Doctor;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Revenue, expenses and net income for a period, optionally for one doctor (admins only).
 * All figures come from App\Services\FinancialReport.
 */
class FinancialReports extends BaseDashboard
{
    use HasFiltersForm;

    protected static string $routePath = 'finance/reports';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdmin();
    }

    public static function getNavigationGroup(): string
    {
        return __('clinic.navigation.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('finance.reports');
    }

    public function getTitle(): string
    {
        return __('finance.reports');
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('from')
                ->label(__('finance.filters.from'))
                ->native(false)
                ->default(today()->startOfMonth()->toDateString()),
            DatePicker::make('until')
                ->label(__('finance.filters.until'))
                ->native(false)
                ->default(today()->toDateString()),
            Select::make('doctor_id')
                ->label(__('finance.filters.doctor'))
                ->options(fn (): array => Doctor::query()->orderBy('name')->pluck('name', 'id')->all())
                ->placeholder(__('finance.filters.all_doctors')),
        ]);
    }

    public function getWidgets(): array
    {
        return [
            FinanceSummaryStats::class,
            DailyRevenue::class,
            MonthlyRevenue::class,
            RevenueByDoctor::class,
            RevenueByService::class,
            RevenueByPaymentMethod::class,
            ExpensesByCategory::class,
        ];
    }
}
