<?php

use App\Enums\UserRole;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Appointments\Pages\CreateAppointment;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Filament\Resources\Doctors\DoctorResource;
use App\Filament\Resources\Doctors\Pages\ListDoctors;
use App\Filament\Resources\Patients\Pages\ListPatients;
use App\Filament\Resources\Patients\PatientResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

it('keeps users without a role out of the dashboard', function () {
    $this->actingAs(User::factory()->withoutRole()->create())
        ->get(PatientResource::getUrl('index'))
        ->assertForbidden();
});

it('lets receptionists look up doctors and services but not change them', function () {
    $doctor = Doctor::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->get(DoctorResource::getUrl('view', ['record' => $doctor]))->assertOk();
    $this->get(ServiceResource::getUrl('index'))->assertOk();
    $this->get(DoctorResource::getUrl('create'))->assertForbidden();
    $this->get(DoctorResource::getUrl('edit', ['record' => $doctor]))->assertForbidden();
    $this->get(ServiceResource::getUrl('create'))->assertForbidden();
});

it('does not let receptionists deactivate a doctor from the table toggle', function () {
    $doctor = Doctor::factory()->create(['is_active' => true]);
    $this->actingAs(User::factory()->create());

    Livewire::test(ListDoctors::class)
        ->call('updateTableColumnState', 'is_active', (string) $doctor->getKey(), false);

    expect($doctor->fresh()->is_active)->toBeTrue();
});

it('lets admins deactivate a doctor from the table toggle', function () {
    $doctor = Doctor::factory()->create(['is_active' => true]);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ListDoctors::class)
        ->call('updateTableColumnState', 'is_active', (string) $doctor->getKey(), false);

    expect($doctor->fresh()->is_active)->toBeFalse();
});

it('restricts user management to admins', function () {
    $this->actingAs(User::factory()->create())
        ->get(UserResource::getUrl('index'))
        ->assertForbidden();

    $this->actingAs(User::factory()->admin()->create())
        ->get(UserResource::getUrl('index'))
        ->assertOk();
});

it('does not let an admin delete their own account', function () {
    $admin = User::factory()->admin()->create();

    expect($admin->can('delete', $admin))->toBeFalse()
        ->and($admin->can('delete', User::factory()->create()))->toBeTrue();
});

it('lets an admin create a doctor account linked to a doctor record', function () {
    $doctor = Doctor::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Dr. Account',
            'email' => 'doctor@example.com',
            'password' => 'secret-password',
            'locale' => 'en',
            'role' => UserRole::Doctor->value,
            'doctor_id' => $doctor->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(User::where('email', 'doctor@example.com')->first())
        ->role->toBe(UserRole::Doctor)
        ->doctor_id->toBe($doctor->id);
});

it('drops the doctor link when the account is not a doctor', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Reception',
            'email' => 'reception@example.com',
            'password' => 'secret-password',
            'locale' => 'ar',
            'role' => UserRole::Doctor->value,
            'doctor_id' => Doctor::factory()->create()->id,
        ])
        ->fillForm(['role' => UserRole::Receptionist->value])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(User::where('email', 'reception@example.com')->first()->doctor_id)->toBeNull();
});

describe('doctor accounts', function () {
    beforeEach(function () {
        $this->doctor = Doctor::factory()->create();
        $this->ownAppointment = Appointment::factory()->for($this->doctor)->create(['appointment_date' => today()]);
        $this->otherAppointment = Appointment::factory()->create(['appointment_date' => today()]);

        $this->actingAs(User::factory()->doctor($this->doctor)->create());
    });

    it('only lists their own appointments and patients', function () {
        Livewire::test(ListAppointments::class)
            ->assertCanSeeTableRecords([$this->ownAppointment])
            ->assertCanNotSeeTableRecords([$this->otherAppointment]);

        Livewire::test(ListPatients::class)
            ->assertCanSeeTableRecords([$this->ownAppointment->patient])
            ->assertCanNotSeeTableRecords([$this->otherAppointment->patient]);
    });

    it('cannot open another doctor\'s appointment or patient', function () {
        $this->get(AppointmentResource::getUrl('view', ['record' => $this->otherAppointment]))->assertNotFound();
        $this->get(PatientResource::getUrl('view', ['record' => $this->otherAppointment->patient]))->assertNotFound();
    });

    it('cannot book, change or cancel appointments', function () {
        $this->get(AppointmentResource::getUrl('create'))->assertForbidden();
        $this->get(AppointmentResource::getUrl('edit', ['record' => $this->ownAppointment]))->assertForbidden();

        Livewire::test(ListAppointments::class)
            ->assertActionHidden(TestAction::make('cancel')->table($this->ownAppointment));
    });

    it('cannot manage doctors or patients', function () {
        $this->get(DoctorResource::getUrl('index'))->assertForbidden();
        $this->get(PatientResource::getUrl('create'))->assertForbidden();
    });
});

it('gives a doctor account without a linked doctor record no clinical access', function () {
    Appointment::factory()->create();

    $this->actingAs(User::factory()->create(['role' => UserRole::Doctor, 'doctor_id' => null]))
        ->get(AppointmentResource::getUrl('index'))
        ->assertForbidden();
});

it('preselects the doctor when only one doctor is active', function () {
    $doctor = Doctor::factory()->create();
    Doctor::factory()->create(['is_active' => false]);
    $this->actingAs(User::factory()->create());

    Livewire::test(CreateAppointment::class)
        ->assertSchemaStateSet(['doctor_id' => $doctor->id]);
});

it('asks for the doctor when several doctors are active', function () {
    Doctor::factory()->count(2)->create();
    $this->actingAs(User::factory()->create());

    Livewire::test(CreateAppointment::class)
        ->assertSchemaStateSet(['doctor_id' => null]);
});

it('does not let a receptionist delete a patient with appointment history', function () {
    $receptionist = User::factory()->create();

    expect($receptionist->can('delete', Appointment::factory()->create()->patient))->toBeFalse()
        ->and($receptionist->can('delete', Patient::factory()->create()))->toBeTrue();
});
