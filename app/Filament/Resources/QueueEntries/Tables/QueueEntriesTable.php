<?php

namespace App\Filament\Resources\QueueEntries\Tables;

use App\Enums\PaymentMethod;
use App\Enums\QueueStatus;
use App\Filament\Resources\Patients\PatientResource;
use App\Filament\Resources\QueueEntries\Actions\CancelQueueEntryAction;
use App\Filament\Resources\QueueEntries\Actions\CollectPaymentAction;
use App\Filament\Resources\QueueEntries\Actions\CompleteConsultationAction;
use App\Filament\Resources\QueueEntries\Actions\EditCheckInAction;
use App\Filament\Resources\QueueEntries\Actions\StartConsultationAction;
use App\Models\QueueEntry;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class QueueEntriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('queue_number')
                    ->label(__('queue.fields.queue_number'))
                    ->badge()
                    ->color('gray')
                    ->prefix('#'),
                TextColumn::make('patient.name')
                    ->label(__('queue.fields.patient'))
                    ->description(fn (QueueEntry $record): string => $record->patient->phone)
                    ->url(fn (QueueEntry $record): string => PatientResource::getUrl('view', ['record' => $record->patient_id]))
                    ->searchable(['name', 'phone'])
                    ->weight('medium'),
                TextColumn::make('doctor.name')
                    ->label(__('queue.fields.doctor')),
                TextColumn::make('service.name')
                    ->label(__('queue.fields.service'))
                    ->description(fn (QueueEntry $record): string => $record->isWalkIn() ? __('queue.walk_in') : __('queue.from_appointment')),
                TextColumn::make('checked_in_at')
                    ->label(__('queue.fields.checked_in_at'))
                    ->time('g:i A')
                    ->description(fn (QueueEntry $record): ?string => self::durationsSummary($record))
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('queue.fields.status'))
                    ->badge(),
                TextColumn::make('amount')
                    ->label(__('queue.fields.amount'))
                    ->numeric(2)
                    ->description(fn (QueueEntry $record): string => self::paymentSummary($record))
                    ->color(fn (QueueEntry $record): ?string => $record->isFullyPaid() ? null : 'warning'),
                TextColumn::make('queue_date')
                    ->label(__('queue.fields.queue_date'))
                    ->date()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['patient', 'doctor', 'service', 'visit'])->withSum('payments', 'amount'))
            // Arrival order; on the "all" tab the newest day comes first.
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('queue_date')->orderBy('checked_in_at')->orderBy('queue_number'))
            ->searchPlaceholder(__('appointments.search_placeholder'))
            ->poll('15s')
            ->recordClasses(fn (QueueEntry $record): string => self::rowClass($record))
            ->filters([
                SelectFilter::make('doctor')
                    ->label(__('queue.fields.doctor'))
                    ->relationship('doctor', 'name'),
                SelectFilter::make('status')
                    ->label(__('queue.fields.status'))
                    ->options(QueueStatus::class),
                SelectFilter::make('payment_method')
                    ->label(__('queue.fields.payment_method'))
                    ->options(PaymentMethod::class)
                    // Entries with at least one payment made this way.
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, string $method) => $query->whereHas('payments', fn (Builder $query) => $query->where('payment_method', $method)),
                    )),
                Filter::make('queue_date')
                    ->schema([
                        DatePicker::make('date')
                            ->label(__('queue.fields.queue_date'))
                            ->native(false),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['date'] ?? null,
                        fn (Builder $query, string $date) => $query->whereDate('queue_date', $date),
                    ))
                    ->indicateUsing(fn (array $data): ?string => ($data['date'] ?? null)
                        ? __('queue.fields.queue_date').': '.Carbon::parse($data['date'])->translatedFormat('j F Y')
                        : null),
            ])
            ->recordActions([
                CollectPaymentAction::make(),
                StartConsultationAction::make(),
                CompleteConsultationAction::make(),
                ActionGroup::make([
                    EditCheckInAction::make(),
                    CancelQueueEntryAction::make(),
                ]),
            ]);
    }

    /**
     * Row colour: green = with the doctor, yellow = next, gray = waiting, blue = completed, red = cancelled
     * (styles in resources/views/filament/queue-row-styles.blade.php).
     */
    public static function rowClass(QueueEntry $record, ?int $nextEntryId = null): string
    {
        if ($record->id === $nextEntryId) {
            return 'queue-row-next';
        }

        return match ($record->status) {
            QueueStatus::Waiting => 'queue-row-waiting',
            QueueStatus::InConsultation => 'queue-row-in-consultation',
            QueueStatus::Completed => 'queue-row-completed',
            QueueStatus::Cancelled => 'queue-row-cancelled',
        };
    }

    /**
     * "Paid 150.00 · Due 50.00", or "Not paid".
     */
    public static function paymentSummary(QueueEntry $record): string
    {
        if ((float) $record->paidAmount() === 0.0 && (float) $record->amount > 0) {
            return __('queue.not_paid');
        }

        if ($record->isFullyPaid()) {
            return __('payments.paid_in_full');
        }

        return __('payments.partly_paid', ['paid' => $record->paidAmount(), 'balance' => $record->balance()]);
    }

    /**
     * "Waiting 12 min" while waiting; "Waited 12 min · consultation 8 min · total 20 min" once completed.
     */
    public static function durationsSummary(QueueEntry $record): ?string
    {
        return match ($record->status) {
            QueueStatus::Waiting => self::minutesLine('waiting_for', $record->waitingMinutes()),
            QueueStatus::InConsultation => self::minutesLine('waited', $record->waitingMinutes()),
            QueueStatus::Completed => implode(' · ', [
                self::minutesLine('waited', $record->waitingMinutes()),
                self::minutesLine('consultation', $record->consultationMinutes()),
                self::minutesLine('total', $record->totalMinutes()),
            ]),
            QueueStatus::Cancelled => null,
        };
    }

    protected static function minutesLine(string $key, ?int $minutes): string
    {
        $line = __("queue.durations.{$key}", ['minutes' => $minutes ?? 0]);

        return is_string($line) ? $line : $key;
    }
}
