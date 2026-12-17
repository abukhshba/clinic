<?php

namespace App\Filament\Resources\Patients\RelationManagers;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only history of the patient's appointments; booking happens through the appointment resource.
 */
class AppointmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'appointments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('appointments.plural');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        /** @var User $user */
        $user = auth()->user();

        return $table
            ->modelLabel(__('appointments.model'))
            ->pluralModelLabel(__('appointments.plural'))
            // A doctor only sees the appointments booked with them.
            ->modifyQueryUsing(fn (Builder $query) => $query->scopes(['visibleTo' => [$user]])->with('doctor'))
            ->columns([
                TextColumn::make('appointment_date')
                    ->label(__('appointments.fields.date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label(__('appointments.fields.time'))
                    ->formatStateUsing(fn (Appointment $record): string => $record->timeRangeLabel()),
                TextColumn::make('doctor.name')
                    ->label(__('appointments.fields.doctor')),
                TextColumn::make('status')
                    ->label(__('appointments.fields.status'))
                    ->badge(),
            ])
            ->defaultSort('appointment_date', 'desc')
            ->headerActions([
                Action::make('book')
                    ->label(__('appointments.actions.book'))
                    ->icon('heroicon-o-plus')
                    ->visible(fn (): bool => AppointmentResource::canCreate())
                    ->url(fn (): string => AppointmentResource::getUrl('create', ['patient' => $this->getOwnerRecord()->getKey()])),
            ])
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Appointment $record): string => AppointmentResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
