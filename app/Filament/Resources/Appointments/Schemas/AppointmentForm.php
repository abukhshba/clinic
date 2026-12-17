<?php

namespace App\Filament\Resources\Appointments\Schemas;

use App\Enums\AppointmentStatus;
use App\Filament\Resources\Doctors\Schemas\DoctorSelect;
use App\Filament\Resources\Patients\Schemas\PatientForm;
use App\Models\Appointment;
use App\Models\DoctorSchedule;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

/**
 * Slot rules (working hours, overlaps) are enforced by App\Services\AppointmentService when saving.
 */
class AppointmentForm
{
    public const DEFAULT_DURATION_MINUTES = 30;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(PatientForm::TWO_COLUMNS)
                    ->columnSpanFull()
                    ->schema([
                        PatientForm::patientSelect(),
                        DoctorSelect::make(),
                        DatePicker::make('appointment_date')
                            ->label(__('appointments.fields.date'))
                            ->native(false)
                            ->displayFormat('l j F Y')
                            ->closeOnDateSelection()
                            ->minDate(fn (?Appointment $record) => $record ? null : today())
                            ->default(today())
                            // Shares its row with the status when editing; the status is hidden when booking.
                            ->columnSpan(fn (string $operation): int|string => $operation === 'create' ? 'full' : 1)
                            ->required()
                            ->live()
                            ->helperText(fn (Get $get): ?string => self::workingHoursHint($get('doctor_id'), $get('appointment_date'))),
                        Select::make('status')
                            ->label(__('appointments.fields.status'))
                            ->options(AppointmentStatus::manualOptions())
                            ->default(AppointmentStatus::Booked)
                            ->required()
                            ->hiddenOn('create'),
                        TimePicker::make('start_time')
                            ->label(__('appointments.fields.start_time'))
                            ->seconds(false)
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                if ($state && blank($get('end_time'))) {
                                    $set('end_time', Carbon::parse($state)->addMinutes(self::DEFAULT_DURATION_MINUTES)->format('H:i'));
                                }
                            }),
                        TimePicker::make('end_time')
                            ->label(__('appointments.fields.end_time'))
                            ->seconds(false)
                            ->required()
                            ->after('start_time'),
                        Textarea::make('notes')
                            ->label(__('appointments.fields.notes'))
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    protected static function workingHoursHint(mixed $doctorId, mixed $date): ?string
    {
        if (blank($doctorId) || blank($date)) {
            return null;
        }

        $day = Carbon::parse($date)->dayOfWeek;

        $shifts = DoctorSchedule::query()
            ->where('doctor_id', $doctorId)
            ->where('day_of_week', $day)
            ->orderBy('start_time')
            ->get()
            ->map(fn (DoctorSchedule $shift): string => $shift->timeRangeLabel());

        return $shifts->isEmpty()
            ? __('appointments.hints.day_off', ['day' => DoctorSchedule::dayName($day)])
            : __('appointments.hints.working_hours', ['day' => DoctorSchedule::dayName($day), 'hours' => $shifts->implode('، ')]);
    }
}
