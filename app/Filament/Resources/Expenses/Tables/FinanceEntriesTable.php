<?php

namespace App\Filament\Resources\Expenses\Tables;

use App\Enums\PaymentMethod;
use App\Filament\Resources\Expenses\Schemas\FinanceEntryForm;
use App\Filament\Resources\QueueEntries\Actions\Concerns\HaltsWithNotification;
use App\Models\DoctorShare;
use App\Models\Expense;
use App\Models\Income;
use App\Models\User;
use App\Services\FinanceEntryService;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * The table shared by manual incomes and expenses.
 */
class FinanceEntriesTable
{
    use HaltsWithNotification;

    /**
     * @param  class-string<Expense|Income>  $model
     */
    public static function configure(Table $table, string $model, string $translations, string $dateField): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('shares.doctor'))
            ->columns([
                TextColumn::make($dateField)
                    ->label(__("{$translations}.fields.date"))
                    ->date()
                    ->sortable(),
                TextColumn::make('description')
                    ->label(__("{$translations}.fields.description"))
                    ->description(fn (Expense|Income $record): ?string => $record->notes)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('category')
                    ->label(__("{$translations}.fields.category"))
                    ->badge()
                    ->color('gray')
                    ->placeholder(__('expenses.uncategorized')),
                TextColumn::make('payment_method')
                    ->label(__("{$translations}.fields.payment_method")),
                TextColumn::make('split')
                    ->label(__('finance.split.column'))
                    ->state(fn (Expense|Income $record): string => $record->shares->isEmpty()
                        ? __('finance.clinic_not_split')
                        : $record->shares->map(fn (DoctorShare $share): string => "{$share->doctor->name}: {$share->amount}")->implode(' · '))
                    ->wrap(),
                TextColumn::make('amount')
                    ->label(__("{$translations}.fields.amount"))
                    ->numeric(2)
                    ->sortable()
                    ->summarize(Sum::make()->label(__('finance.total'))->numeric(2)),
                TextColumn::make('creator.name')
                    ->label(__('expenses.fields.created_by'))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort($dateField, 'desc')
            ->filters([
                Filter::make('period')
                    ->schema([
                        DatePicker::make('from')->label(__('finance.filters.from'))->native(false),
                        DatePicker::make('until')->label(__('finance.filters.until'))->native(false),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate($dateField, '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date) => $query->whereDate($dateField, '<=', $date))),
                SelectFilter::make('category')
                    ->label(__("{$translations}.fields.category"))
                    ->options(fn (): array => $model::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category', 'category')->all()),
                SelectFilter::make('payment_method')
                    ->label(__("{$translations}.fields.payment_method"))
                    ->options(PaymentMethod::class),
                SelectFilter::make('doctor')
                    ->label(__('finance.split.doctor'))
                    ->relationship('shares.doctor', 'name'),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (Expense|Income $record, array $data): array => FinanceEntryForm::fillWithShares($record, $data))
                    ->using(fn (Expense|Income $record, array $data): Expense|Income => self::save($record, $data)),
                DeleteAction::make(),
            ]);
    }

    /**
     * Saves through FinanceEntryService; a rule violation (e.g. a split that does not add up) is shown as a notification.
     *
     * @param  array<string, mixed>  $data
     */
    public static function save(Expense|Income|null $record, array $data, ?string $model = null): Expense|Income
    {
        $service = app(FinanceEntryService::class);
        $user = auth()->user();
        $user = $user instanceof User ? $user : null;

        try {
            return $record instanceof Income || $model === Income::class
                ? $service->saveIncome($record instanceof Income ? $record : null, $data, $user)
                : $service->saveExpense($record instanceof Expense ? $record : null, $data, $user);
        } catch (ValidationException $exception) {
            (new self)->reportAndHalt($exception);
        }
    }
}
