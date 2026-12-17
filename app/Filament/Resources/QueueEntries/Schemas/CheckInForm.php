<?php

namespace App\Filament\Resources\QueueEntries\Schemas;

use App\Enums\PaymentMethod;
use App\Models\Service;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;

/**
 * The details recorded when a patient arrives. Business rules live in App\Services\QueueService.
 */
class CheckInForm
{
    /**
     * @param  int|null  $doctorId  The doctor when already known (appointment check-in); null to follow the form's doctor_id field.
     * @param  bool  $withPayment  Offer "paid now" (check-in only; later payments use the collect payment action).
     * @return array<Component>
     */
    public static function components(?int $doctorId = null, bool $withPayment = true): array
    {
        return array_values(array_filter([
            Select::make('service_id')
                ->label(__('queue.fields.service'))
                ->options(fn (Get $get): array => self::serviceOptions($doctorId ?? $get('doctor_id')))
                ->default(fn (Get $get): ?int => Service::defaultIdFor($doctorId ?? (is_numeric($get('doctor_id')) ? (int) $get('doctor_id') : null)))
                ->required(),
            TextInput::make('amount')
                ->label(__('queue.fields.amount'))
                ->numeric()
                ->minValue(0)
                ->maxValue(99999999.99)
                ->step(0.01)
                ->required(),
            $withPayment ? Select::make('payment_method')
                ->label(__('queue.fields.payment_method'))
                ->options(PaymentMethod::class)
                ->placeholder(__('queue.not_paid'))
                ->helperText(__('queue.payment_method_helper')) : null,
            Textarea::make('notes')
                ->label(__('queue.fields.notes'))
                ->rows(2)
                ->columnSpanFull(),
        ]));
    }

    /**
     * @return array<int, string>
     */
    protected static function serviceOptions(mixed $doctorId): array
    {
        if (blank($doctorId)) {
            return [];
        }

        return Service::query()
            ->where('doctor_id', $doctorId)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
