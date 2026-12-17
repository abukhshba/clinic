<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Filament\Resources\Patients\PatientResource;
use App\Models\Doctor;
use App\Models\Payment;
use App\Models\Service;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['queueEntry.patient', 'queueEntry.doctor', 'queueEntry.service', 'receiver']))
            ->columns([
                TextColumn::make('paid_at')
                    ->label(__('payments.fields.paid_at'))
                    ->dateTime('j M Y, g:i A')
                    ->sortable(),
                TextColumn::make('queueEntry.patient.name')
                    ->label(__('payments.fields.patient'))
                    ->url(fn (Payment $record): string => PatientResource::getUrl('view', ['record' => $record->queueEntry->patient_id]))
                    ->searchable(),
                TextColumn::make('queueEntry.doctor.name')
                    ->label(__('payments.fields.doctor')),
                TextColumn::make('queueEntry.service.name')
                    ->label(__('payments.fields.service')),
                TextColumn::make('type')
                    ->label(__('payments.fields.type'))
                    ->badge(),
                TextColumn::make('payment_method')
                    ->label(__('payments.fields.payment_method'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('amount')
                    ->label(__('payments.fields.amount'))
                    ->numeric(2)
                    ->sortable()
                    ->color(fn (Payment $record): ?string => (float) $record->amount < 0 ? 'danger' : null)
                    ->summarize(Sum::make()->label(__('finance.total'))->numeric(2)),
                TextColumn::make('receiver.name')
                    ->label(__('payments.fields.received_by'))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('notes')
                    ->label(__('payments.fields.notes'))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('paid_at', 'desc')
            ->filters([
                Filter::make('period')
                    ->schema([
                        DatePicker::make('from')->label(__('finance.filters.from'))->native(false),
                        DatePicker::make('until')->label(__('finance.filters.until'))->native(false),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('paid_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date) => $query->whereDate('paid_at', '<=', $date))),
                SelectFilter::make('doctor')
                    ->label(__('payments.fields.doctor'))
                    ->options(fn (): array => Doctor::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, string $doctorId) => $query->whereHas('queueEntry', fn (Builder $query) => $query->where('doctor_id', $doctorId)),
                    )),
                SelectFilter::make('service')
                    ->label(__('payments.fields.service'))
                    ->options(fn (): array => Service::query()->with('doctor')->orderBy('name')->get()
                        ->mapWithKeys(fn (Service $service): array => [$service->id => "{$service->name} — {$service->doctor->name}"])
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, string $serviceId) => $query->whereHas('queueEntry', fn (Builder $query) => $query->where('service_id', $serviceId)),
                    )),
                SelectFilter::make('type')
                    ->label(__('payments.fields.type'))
                    ->options(PaymentType::class),
                SelectFilter::make('payment_method')
                    ->label(__('payments.fields.payment_method'))
                    ->options(PaymentMethod::class),
            ]);
    }
}
