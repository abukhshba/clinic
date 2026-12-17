<?php

use App\Enums\AppointmentStatus;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Appointments\Pages\CreateAppointment;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Filament\Resources\Doctors\DoctorResource;
use App\Filament\Resources\Doctors\Pages\CreateDoctor;
use App\Filament\Resources\Patients\Pages\ListPatients;
use App\Filament\Resources\Patients\PatientResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->admin()->create();
    $this->actingAs($this->user);
});

it('renders every resource page', function (string $resource, string $model) {
    $record = $model::factory()->create();

    $this->get($resource::getUrl('index'))->assertOk();
    $this->get($resource::getUrl('create'))->assertOk();
    $this->get($resource::getUrl('view', ['record' => $record]))->assertOk();
    $this->get($resource::getUrl('edit', ['record' => $record]))->assertOk();
})->with([
    'patients' => [PatientResource::class, Patient::class],
    'doctors' => [DoctorResource::class, Doctor::class],
    'services' => [ServiceResource::class, Service::class],
    'appointments' => [AppointmentResource::class, Appointment::class],
]);

it('finds every patient sharing a phone number', function () {
    $mother = Patient::factory()->create(['name' => 'Mother', 'phone' => '01012345678']);
    $child = Patient::factory()->create(['name' => 'Child', 'phone' => '01012345678']);
    $other = Patient::factory()->create(['name' => 'Someone', 'phone' => '01199999999']);

    Livewire::test(ListPatients::class)
        ->searchTable('0101234')
        ->assertCanSeeTableRecords([$mother, $child])
        ->assertCanNotSeeTableRecords([$other]);
});

it('creates a doctor with working hours', function () {
    Livewire::test(CreateDoctor::class)
        ->fillForm([
            'name' => 'Dr. Test',
            'specialty' => 'Pediatrics',
            'is_active' => true,
            'schedules' => [
                ['day_of_week' => 6, 'start_time' => '17:00', 'end_time' => '21:00'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Doctor::where('name', 'Dr. Test')->first()->schedules)->toHaveCount(1);
});

it('books an appointment from the form', function () {
    $doctor = Doctor::factory()->workingEveryDay()->create();
    $patient = Patient::factory()->create();

    Livewire::test(CreateAppointment::class)
        ->fillForm([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => now()->addDay()->toDateString(),
            'start_time' => '17:00',
            'end_time' => '17:30',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Appointment::first())
        ->doctor_id->toBe($doctor->id)
        ->created_by->toBe($this->user->id);
});

it('shows a conflict error on the appointment form', function () {
    $existing = Appointment::factory()->for(Doctor::factory()->workingEveryDay())->create();

    Livewire::test(CreateAppointment::class)
        ->fillForm([
            'patient_id' => Patient::factory()->create()->id,
            'doctor_id' => $existing->doctor_id,
            'appointment_date' => $existing->appointment_date->toDateString(),
            'start_time' => '17:15',
            'end_time' => '17:45',
        ])
        ->call('create')
        ->assertHasFormErrors(['start_time']);

    expect(Appointment::count())->toBe(1);
});

it('cancels an appointment from the table', function () {
    $appointment = Appointment::factory()->create(['appointment_date' => today()]);

    Livewire::test(ListAppointments::class)
        ->callAction(TestAction::make('cancel')->table($appointment));

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Cancelled);
});
