<?php

namespace App\Filament\Resources\Expenses\Schemas;

use App\Enums\PaymentMethod;
use App\Models\Doctor;
use App\Models\Expense;
use App\Models\Income;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * The form shared by manual incomes and expenses: the entry itself, and optionally its split between doctors.
 * The split must add up to the total (enforced by App\Services\FinanceEntryService).
 */
class FinanceEntryForm
{
    /**
     * @param  class-string<Expense|Income>  $model
     * @param  string  $translations  Translation file with the entry's field labels ("expenses" or "incomes").
     */
    public static function configure(Schema $schema, string $model, string $translations, string $dateField): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('description')
                    ->label(__("{$translations}.fields.description"))
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                TextInput::make('amount')
                    ->label(__("{$translations}.fields.amount"))
                    ->numeric()
                    ->minValue(0.01)
                    ->maxValue(99999999.99)
                    ->step(0.01)
                    ->live(onBlur: true)
                    ->required(),
                DatePicker::make($dateField)
                    ->label(__("{$translations}.fields.date"))
                    ->native(false)
                    ->default(today())
                    ->required(),
                TextInput::make('category')
                    ->label(__("{$translations}.fields.category"))
                    ->maxLength(100)
                    ->datalist(fn (): array => self::categorySuggestions($model, $translations)),
                Select::make('payment_method')
                    ->label(__("{$translations}.fields.payment_method"))
                    ->options(PaymentMethod::class)
                    ->default(PaymentMethod::Cash->value)
                    ->required(),
                Textarea::make('notes')
                    ->label(__("{$translations}.fields.notes"))
                    ->rows(2)
                    ->columnSpanFull(),
                Toggle::make('is_split')
                    ->label(__('finance.split.toggle'))
                    ->helperText(__('finance.split.toggle_help'))
                    ->live()
                    ->columnSpanFull(),
                Repeater::make('shares')
                    ->label(__('finance.split.shares'))
                    ->visible(fn (Get $get): bool => (bool) $get('is_split'))
                    ->table([
                        TableColumn::make(__('finance.split.doctor')),
                        TableColumn::make(__('finance.split.amount')),
                    ])
                    ->schema([
                        Select::make('doctor_id')
                            ->hiddenLabel()
                            ->options(fn (): array => Doctor::query()->orderByDesc('is_active')->orderBy('name')->pluck('name', 'id')->all())
                            ->distinct()
                            ->required(),
                        TextInput::make('amount')
                            ->hiddenLabel()
                            ->numeric()
                            ->minValue(0.01)
                            ->step(0.01)
                            ->live(onBlur: true)
                            ->required(),
                    ])
                    ->defaultItems(2)
                    ->minItems(1)
                    ->addActionLabel(__('finance.split.add_doctor'))
                    ->hint(fn (Get $get): string => self::splitHint($get('amount'), $get('shares')))
                    ->columnSpanFull(),
            ]);
    }

    /**
     * "Allocated 300.00 of 500.00 — 200.00 left".
     */
    protected static function splitHint(mixed $total, mixed $shares): string
    {
        $allocated = collect(is_array($shares) ? $shares : [])
            ->sum(fn (mixed $share): float => is_array($share) && is_numeric($share['amount'] ?? null) ? (float) $share['amount'] : 0.0);
        $total = is_numeric($total) ? (float) $total : 0.0;

        return __('finance.split.hint', [
            'allocated' => number_format($allocated, 2),
            'total' => number_format($total, 2),
            'left' => number_format($total - $allocated, 2),
        ]);
    }

    /**
     * Form data for editing an entry, including its split.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function fillWithShares(Expense|Income $entry, array $data): array
    {
        $shares = $entry->shares()->get(['doctor_id', 'amount']);

        return [
            ...$data,
            'is_split' => $shares->isNotEmpty(),
            'shares' => $shares->map(fn ($share): array => ['doctor_id' => $share->doctor_id, 'amount' => $share->amount])->all(),
        ];
    }

    /**
     * The clinic's own categories plus a few common ones.
     *
     * @param  class-string<Expense|Income>  $model
     * @return array<int, string>
     */
    protected static function categorySuggestions(string $model, string $translations): array
    {
        $common = __("{$translations}.category_suggestions");

        return $model::query()
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->get(['category'])
            ->toBase()
            ->map(fn (Expense|Income $entry): string => (string) $entry->category)
            ->merge(is_array($common) ? $common : [])
            ->unique()
            ->values()
            ->all();
    }
}
