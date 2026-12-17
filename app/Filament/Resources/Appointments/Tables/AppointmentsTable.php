<?php

namespace App\Filament\Resources\Appointments\Tables;

use App\Enums\AppointmentStatus;
use App\Filament\Resources\QueueEntries\Actions\CheckInAppointmentAction;
use App\Models\Appointment;
use App\Models\User;
use App\Services\AppointmentService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class AppointmentsTable
{
    public static function configure(Table $table): Table
    {
        /** @var User $user */
        $user = auth()->user();

        return $table
            ->columns([
                TextColumn::make('appointment_date')
                    ->label(__('appointments.fields.date'))
                    ->date('D j M Y')
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label(__('appointments.fields.time'))
                    ->formatStateUsing(fn (Appointment $record): string => $record->timeRangeLabel())
                    ->sortable(),
                TextColumn::make('patient.name')
                    ->label(__('appointments.fields.patient'))
                    ->description(fn (Appointment $record): string => $record->patient->phone)
                    ->searchable(['name', 'phone']),
                TextColumn::make('doctor.name')
                    ->label(__('appointments.fields.doctor'))
                    // A doctor only sees their own agenda, so the column would repeat their name.
                    ->hidden($user->isDoctor()),
                TextColumn::make('status')
                    ->label(__('appointments.fields.status'))
                    ->badge(),
                TextColumn::make('notes')
                    ->label(__('appointments.fields.notes'))
                    ->limit(40)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['patient', 'doctor']))
            ->defaultSort(fn (Builder $query) => $query->orderBy('appointment_date')->orderBy('start_time'))
            ->searchPlaceholder(__('appointments.search_placeholder'))
            ->filters([
                SelectFilter::make('doctor')
                    ->label(__('appointments.fields.doctor'))
                    ->relationship('doctor', 'name')
                    ->hidden($user->isDoctor()),
                SelectFilter::make('status')
                    ->label(__('appointments.fields.status'))
                    ->options(AppointmentStatus::class),
                Filter::make('appointment_date')
                    ->schema([
                        DatePicker::make('date')
                            ->label(__('appointments.fields.date'))
                            ->native(false),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['date'] ?? null,
                        fn (Builder $query, string $date) => $query->whereDate('appointment_date', $date),
                    ))
                    ->indicateUsing(fn (array $data): ?string => ($data['date'] ?? null)
                        ? __('appointments.fields.date').': '.Carbon::parse($data['date'])->translatedFormat('j F Y')
                        : null),
            ])
            ->recordActions([
                CheckInAppointmentAction::make(),
                ViewAction::make(),
                ActionGroup::make([
                    EditAction::make(),
                    self::statusAction('cancel', __('appointments.actions.cancel'), AppointmentStatus::Cancelled, 'heroicon-o-x-circle'),
                    self::statusAction('markNoShow', __('appointments.actions.mark_no_show'), AppointmentStatus::NoShow, 'heroicon-o-user-minus'),
                ]),
            ]);
    }

    public static function statusAction(string $name, string $label, AppointmentStatus $status, string $icon): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($status->getColor())
            ->requiresConfirmation()
            // Custom actions are not covered by resource authorization, so check the policy here.
            ->visible(fn (Appointment $record): bool => $record->status === AppointmentStatus::Booked && (auth()->user()?->can('update', $record) ?? false))
            ->action(fn (Appointment $record) => app(AppointmentService::class)->update($record, ['status' => $status]))
            ->successNotificationTitle(__('appointments.notifications.updated'));
    }
}
