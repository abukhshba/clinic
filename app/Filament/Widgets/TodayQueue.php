<?php

namespace App\Filament\Widgets;

use App\Enums\QueueStatus;
use App\Enums\VisitType;
use App\Filament\Resources\Patients\Actions\AddPregnancyFollowupAction;
use App\Filament\Resources\Patients\Actions\StartPregnancyAction;
use App\Filament\Resources\Patients\PatientResource;
use App\Filament\Resources\QueueEntries\Actions\CancelQueueEntryAction;
use App\Filament\Resources\QueueEntries\Actions\CollectPaymentAction;
use App\Filament\Resources\QueueEntries\Actions\CompleteConsultationAction;
use App\Filament\Resources\QueueEntries\Actions\EditCheckInAction;
use App\Filament\Resources\QueueEntries\Actions\StartConsultationAction;
use App\Filament\Resources\QueueEntries\Actions\WalkInCheckInAction;
use App\Filament\Resources\QueueEntries\Tables\QueueEntriesTable;
use App\Filament\Widgets\Concerns\FollowsSelectedDoctor;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Today's queue of the selected doctor, in queue order and coloured by status:
 * green = with the doctor, yellow = next, gray = waiting, blue = completed, red = cancelled.
 * Every queue action is here; each one checks who may use it.
 */
class TodayQueue extends TableWidget
{
    use FollowsSelectedDoctor;

    protected int|string|array $columnSpan = 'full';

    protected ?int $nextEntryId = null;

    protected bool $nextEntryResolved = false;

    protected function getTableHeading(): string|Htmlable|null
    {
        return __('dashboard.queue_heading');
    }

    public function table(Table $table): Table
    {
        /** @var User $user */
        $user = auth()->user();

        return $table
            ->query(fn () => QueueEntry::query()
                ->scopes(['visibleTo' => [$user]])
                ->where('doctor_id', $this->doctorId())
                ->whereDate('queue_date', today())
                ->with(['patient', 'service', 'visit'])
                ->withSum('payments', 'amount'))
            ->defaultSort('queue_number')
            ->poll('15s')
            ->paginated(false)
            ->recordClasses(fn (QueueEntry $record): string => QueueEntriesTable::rowClass($record, $this->nextEntryId()))
            ->emptyStateHeading(__('queue.empty'))
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->columns([
                TextColumn::make('queue_number')
                    ->label(__('queue.fields.queue_number'))
                    ->badge()
                    ->color(fn (QueueEntry $record): string => $this->statusColor($record))
                    ->prefix('#'),
                TextColumn::make('patient.name')
                    ->label(__('queue.fields.patient'))
                    ->description(fn (QueueEntry $record): ?string => $record->patient->ageLabel())
                    ->weight('medium'),
                TextColumn::make('service.name')
                    ->label(__('queue.fields.service'))
                    ->description(fn (QueueEntry $record): string => $record->isWalkIn() ? __('queue.walk_in') : __('queue.from_appointment')),
                TextColumn::make('checked_in_at')
                    ->label(__('queue.fields.checked_in_at'))
                    ->time('g:i A')
                    ->description(fn (QueueEntry $record): ?string => QueueEntriesTable::durationsSummary($record)),
                TextColumn::make('status')
                    ->label(__('queue.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (QueueEntry $record): string => $record->id === $this->nextEntryId() ? __('dashboard.next') : $record->status->getLabel())
                    ->color(fn (QueueEntry $record): string => $this->statusColor($record)),
                TextColumn::make('amount')
                    ->label(__('queue.fields.amount'))
                    ->numeric(2)
                    ->description(fn (QueueEntry $record): string => QueueEntriesTable::paymentSummary($record))
                    ->visible(fn (): bool => auth()->user()?->managesFrontDesk() ?? false),
            ])
            ->headerActions([
                WalkInCheckInAction::make()
                    ->fillForm(fn (): array => ['doctor_id' => $this->doctorId(), 'service_id' => Service::defaultIdFor($this->doctorId())]),
            ])
            ->recordActions([
                CollectPaymentAction::make(),
                StartConsultationAction::make(),
                self::notesAction(),
                CompleteConsultationAction::make(),
                AddPregnancyFollowupAction::make(),
                StartPregnancyAction::make(),
                ActionGroup::make([
                    Action::make('openProfile')
                        ->label(__('queue.actions.open_profile'))
                        ->icon(Heroicon::OutlinedIdentification)
                        ->url(fn (QueueEntry $record): string => PatientResource::getUrl('view', ['record' => $record->patient_id])),
                    EditCheckInAction::make(),
                    CancelQueueEntryAction::make(),
                ]),
            ]);
    }

    /**
     * The first patient still waiting (same order as the queue: arrival time, then number).
     */
    protected function nextEntryId(): ?int
    {
        if (! $this->nextEntryResolved) {
            $this->nextEntryResolved = true;

            /** @var User $user */
            $user = auth()->user();

            $next = QueueEntry::query()
                ->scopes(['visibleTo' => [$user]])
                ->where('doctor_id', $this->doctorId())
                ->whereDate('queue_date', today())
                ->where('status', QueueStatus::Waiting)
                ->orderBy('checked_in_at')
                ->orderBy('queue_number')
                ->value('id');

            $this->nextEntryId = is_int($next) ? $next : null;
        }

        return $this->nextEntryId;
    }

    protected function statusColor(QueueEntry $record): string
    {
        return $record->id === $this->nextEntryId() ? 'warning' : $record->status->getColor();
    }

    /**
     * Save consultation notes while the patient is still in the room, without completing.
     */
    protected static function notesAction(): Action
    {
        return Action::make('consultationNotes')
            ->label(__('queue.actions.notes'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->visible(fn (QueueEntry $record): bool => $record->status === QueueStatus::InConsultation
                && $record->visit !== null
                && (auth()->user()?->can('update', $record->visit) ?? false))
            ->fillForm(fn (QueueEntry $record): array => [
                'visit_type' => $record->visit?->visit_type,
                'notes' => $record->visit?->notes,
            ])
            ->schema([
                Select::make('visit_type')
                    ->label(__('visits.fields.visit_type'))
                    ->options(VisitType::class),
                Textarea::make('notes')
                    ->label(__('visits.fields.notes'))
                    ->rows(8),
            ])
            ->action(function (QueueEntry $record, array $data, Action $action): void {
                $record->visit?->update($data);
                $action->success();
            })
            ->successNotificationTitle(__('visits.notifications.saved'));
    }
}
