<?php

namespace App\Filament\Resources\QueueEntries\Actions;

use App\Enums\PaymentMethod;
use App\Enums\QueueStatus;
use App\Filament\Resources\QueueEntries\Actions\Concerns\ReportsWorkflowErrors;
use App\Models\QueueEntry;
use App\Models\User;
use App\Services\QueueService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Collect what the patient still owes, in full or in part, after check-in.
 */
class CollectPaymentAction extends Action
{
    use ReportsWorkflowErrors;

    public static function getDefaultName(): ?string
    {
        return 'collectPayment';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('payments.actions.collect'))
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (QueueEntry $record): bool => $record->status !== QueueStatus::Cancelled
                && ! $record->isFullyPaid()
                && (auth()->user()?->can('collectPayment', $record) ?? false))
            ->modalDescription(fn (QueueEntry $record): string => __('payments.balance_line', [
                'charged' => $record->amount,
                'paid' => $record->paidAmount(),
                'balance' => $record->balance(),
            ]))
            ->fillForm(fn (QueueEntry $record): array => ['amount' => $record->balance(), 'payment_method' => PaymentMethod::Cash->value])
            ->schema([
                TextInput::make('amount')
                    ->label(__('payments.fields.amount'))
                    ->numeric()
                    ->minValue(0.01)
                    ->step(0.01)
                    ->required(),
                Select::make('payment_method')
                    ->label(__('payments.fields.payment_method'))
                    ->options(PaymentMethod::class)
                    ->required(),
                TextInput::make('notes')
                    ->label(__('payments.fields.notes')),
            ])
            ->action(function (QueueEntry $record, array $data): void {
                $user = auth()->user();

                $this->runWorkflowStep(fn () => app(QueueService::class)->recordPayment($record, $data, $user instanceof User ? $user : null));
            })
            ->successNotificationTitle(__('payments.notifications.recorded'));
    }
}
