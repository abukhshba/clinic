<?php

namespace App\Filament\Widgets;

use App\Enums\AppointmentStatus;
use App\Filament\Resources\Appointments\Tables\AppointmentsTable;
use App\Filament\Resources\QueueEntries\Actions\CheckInAppointmentAction;
use App\Filament\Widgets\Concerns\FollowsSelectedDoctor;
use App\Models\Appointment;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\Support\Htmlable;

/**
 * The selected doctor's appointments today that have not arrived yet, ready to be checked in.
 */
class TodayAppointments extends TableWidget
{
    use FollowsSelectedDoctor;

    protected int|string|array $columnSpan = 'full';

    protected function getTableHeading(): string|Htmlable|null
    {
        return __('dashboard.appointments_heading');
    }

    public function table(Table $table): Table
    {
        /** @var User $user */
        $user = auth()->user();

        return $table
            ->query(fn () => Appointment::query()
                ->scopes(['visibleTo' => [$user]])
                ->where('doctor_id', $this->doctorId())
                ->whereDate('appointment_date', today())
                ->where('status', AppointmentStatus::Booked)
                ->with('patient'))
            ->defaultSort('start_time')
            ->poll('30s')
            ->paginated(false)
            ->emptyStateHeading(__('dashboard.no_appointments_left'))
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->columns([
                TextColumn::make('start_time')
                    ->label(__('appointments.fields.time'))
                    ->state(fn (Appointment $record): string => $record->timeRangeLabel())
                    ->badge()
                    ->color('gray'),
                TextColumn::make('patient.name')
                    ->label(__('appointments.fields.patient'))
                    ->weight('medium'),
                TextColumn::make('patient.phone')
                    ->label(__('patients.fields.phone')),
                TextColumn::make('notes')
                    ->label(__('appointments.fields.notes'))
                    ->placeholder('-')
                    ->limit(40),
            ])
            ->recordActions([
                CheckInAppointmentAction::make(),
                ActionGroup::make([
                    AppointmentsTable::statusAction('cancel', __('appointments.actions.cancel'), AppointmentStatus::Cancelled, 'heroicon-o-x-circle'),
                    AppointmentsTable::statusAction('markNoShow', __('appointments.actions.mark_no_show'), AppointmentStatus::NoShow, 'heroicon-o-user-minus'),
                ]),
            ]);
    }
}
