<?php

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use App\Services\AppointmentService;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    // The error messages asserted below are the English translations.
    app()->setLocale('en');

    $this->service = app(AppointmentService::class);
    $this->doctor = Doctor::factory()->workingEveryDay('17:00:00', '21:00:00')->create();
    $this->patient = Patient::factory()->create();
    $this->date = now()->addDay()->toDateString();

    $this->book = fn (array $overrides = []) => $this->service->create([
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'appointment_date' => $this->date,
        'start_time' => '17:00',
        'end_time' => '17:30',
        ...$overrides,
    ]);
});

it('books an appointment inside working hours', function () {
    $appointment = ($this->book)();

    expect($appointment->status)->toBe(AppointmentStatus::Booked)
        ->and($appointment->start_time)->toBe('17:00:00')
        ->and($appointment->end_time)->toBe('17:30:00');
});

it('records who created the appointment', function () {
    $user = User::factory()->create();

    $appointment = $this->service->create([
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'appointment_date' => $this->date,
        'start_time' => '18:00',
        'end_time' => '18:30',
    ], $user);

    expect($appointment->creator->is($user))->toBeTrue();
});

it('rejects overlapping appointments for the same doctor', function (string $start, string $end) {
    ($this->book)(['start_time' => '18:00', 'end_time' => '18:30']);

    ($this->book)(['start_time' => $start, 'end_time' => $end]);
})->with([
    'same slot' => ['18:00', '18:30'],
    'starts inside' => ['18:15', '18:45'],
    'ends inside' => ['17:45', '18:15'],
    'contains it' => ['17:30', '19:00'],
    'inside it' => ['18:10', '18:20'],
])->throws(ValidationException::class, 'already has an appointment');

it('allows back-to-back appointments', function () {
    ($this->book)();

    expect(($this->book)(['start_time' => '17:30', 'end_time' => '18:00']))->toBeInstanceOf(Appointment::class);
});

it('allows different doctors at the same time', function () {
    ($this->book)();
    $other = Doctor::factory()->workingEveryDay('17:00:00', '21:00:00')->create();

    expect(($this->book)(['doctor_id' => $other->id]))->toBeInstanceOf(Appointment::class);
});

it('ignores cancelled appointments when checking overlaps', function () {
    $first = ($this->book)();
    $this->service->update($first, ['status' => AppointmentStatus::Cancelled]);

    expect(($this->book)())->toBeInstanceOf(Appointment::class);
});

it('rejects appointments outside working hours', function () {
    ($this->book)(['start_time' => '20:45', 'end_time' => '21:15']);
})->throws(ValidationException::class, 'not working');

it('rejects appointments on a day the doctor does not work', function () {
    $doctor = Doctor::factory()->create(); // no schedule at all

    ($this->book)(['doctor_id' => $doctor->id]);
})->throws(ValidationException::class, 'not working');

it('rejects appointments for inactive doctors', function () {
    $this->doctor->update(['is_active' => false]);

    ($this->book)();
})->throws(ValidationException::class, 'inactive');

it('rejects an end time before the start time', function () {
    ($this->book)(['start_time' => '18:00', 'end_time' => '17:30']);
})->throws(ValidationException::class, 'end time must be after');

it('does not conflict with itself when rescheduling', function () {
    $appointment = ($this->book)();

    $this->service->update($appointment, ['start_time' => '17:15', 'end_time' => '17:45']);

    expect($appointment->fresh()->start_time)->toBe('17:15:00');
});

it('rejects rebooking a cancelled appointment into a taken slot', function () {
    $cancelled = ($this->book)();
    $this->service->update($cancelled, ['status' => AppointmentStatus::Cancelled]);
    ($this->book)();

    $this->service->update($cancelled, ['status' => AppointmentStatus::Booked]);
})->throws(ValidationException::class, 'already has an appointment');

it('lets notes be edited after the doctor schedule changed', function () {
    $appointment = ($this->book)();
    $this->doctor->schedules()->delete();

    $this->service->update($appointment, ['notes' => 'Bring previous lab results']);

    expect($appointment->fresh()->notes)->toBe('Bring previous lab results');
});
