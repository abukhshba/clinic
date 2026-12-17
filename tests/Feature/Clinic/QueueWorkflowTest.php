<?php

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\QueueStatus;
use App\Enums\VisitStatus;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Filament\Resources\Patients\PatientResource;
use App\Filament\Resources\Patients\RelationManagers\VisitsRelationManager;
use App\Filament\Resources\QueueEntries\Pages\ListQueueEntries;
use App\Filament\Resources\QueueEntries\QueueEntryResource;
use App\Filament\Widgets\TodayQueue;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->doctor = Doctor::factory()->workingEveryDay()->create();
    $this->service = Service::factory()->for($this->doctor)->create();
    $this->receptionist = User::factory()->create();
});

it('runs an appointment from booking to a completed consultation', function () {
    $appointment = Appointment::factory()->for($this->doctor)->create(['appointment_date' => today()]);
    $doctorUser = User::factory()->doctor($this->doctor)->create();

    // Reception: the patient arrives.
    $this->actingAs($this->receptionist);

    Livewire::test(ListAppointments::class)
        ->callAction(TestAction::make('checkIn')->table($appointment), [
            'service_id' => $this->service->id,
            'amount' => 350,
            'payment_method' => PaymentMethod::Cash->value,
        ])
        ->assertHasNoFormErrors()
        ->assertActionHidden(TestAction::make('checkIn')->table($appointment->fresh()));

    $entry = QueueEntry::sole();

    expect($entry->appointment_id)->toBe($appointment->id)
        ->and($entry->status)->toBe(QueueStatus::Waiting)
        ->and($appointment->fresh()->status)->toBe(AppointmentStatus::CheckedIn);

    // Doctor: calls the patient in, writes notes, completes.
    $this->actingAs($doctorUser);

    Livewire::test(TodayQueue::class)
        ->assertCanSeeTableRecords([$entry])
        ->callAction(TestAction::make('startConsultation')->table($entry))
        ->callAction(TestAction::make('completeConsultation')->table($entry->fresh()), [
            'notes' => 'Routine check. All good.',
        ]);

    expect($entry->fresh()->status)->toBe(QueueStatus::Completed)
        ->and(Visit::sole())
        ->status->toBe(VisitStatus::Completed)
        ->notes->toBe('Routine check. All good.');
});

it('runs a walk-in from check-in to a completed consultation at the front desk', function () {
    $mother = Patient::factory()->create(['phone' => '01012345678']);
    $child = Patient::factory()->create(['phone' => '01012345678']);
    $this->actingAs($this->receptionist);

    Livewire::test(ListQueueEntries::class)
        ->callAction('walkIn', [
            'patient_id' => $child->id,
            'doctor_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'amount' => 200,
        ])
        ->assertHasNoFormErrors();

    $entry = QueueEntry::sole();

    expect($entry->patient->is($child))->toBeTrue()
        ->and($entry->appointment_id)->toBeNull();

    // A doctor without a login: the receptionist starts and completes the consultation.
    Livewire::test(ListQueueEntries::class)
        ->assertCanSeeTableRecords([$entry])
        ->callAction(TestAction::make('startConsultation')->table($entry))
        ->callAction(TestAction::make('completeConsultation')->table($entry->fresh()));

    expect($entry->fresh()->status)->toBe(QueueStatus::Completed)
        ->and(Visit::sole()->status)->toBe(VisitStatus::Completed)
        ->and($mother->queueEntries()->exists())->toBeFalse();
});

it('does not offer check-in for appointments on another day', function () {
    $appointment = Appointment::factory()->for($this->doctor)->create(['appointment_date' => today()->addDay()]);
    $this->actingAs($this->receptionist);

    Livewire::test(ListAppointments::class)
        ->set('activeTab', 'upcoming')
        ->assertActionHidden(TestAction::make('checkIn')->table($appointment));
});

it('lets the receptionist filter the queue by doctor', function () {
    $otherDoctor = Doctor::factory()->create();
    $mine = QueueEntry::factory()->for($this->doctor)->create(['service_id' => $this->service->id]);
    $theirs = QueueEntry::factory()->for($otherDoctor)->create();
    $this->actingAs($this->receptionist);

    Livewire::test(ListQueueEntries::class)
        ->assertCanSeeTableRecords([$mine, $theirs])
        ->filterTable('doctor', $this->doctor->id)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs]);
});

it('shows each doctor only their own queue', function () {
    $otherDoctor = Doctor::factory()->create();
    $mine = QueueEntry::factory()->for($this->doctor)->create(['service_id' => $this->service->id]);
    $theirs = QueueEntry::factory()->for($otherDoctor)->create();

    $this->actingAs(User::factory()->doctor($this->doctor)->create());

    Livewire::test(TodayQueue::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs]);

    $this->get(QueueEntryResource::getUrl('index'))->assertForbidden();
});

it('lets a doctor open the profile of a walk-in patient they are seeing', function () {
    $entry = QueueEntry::factory()->for($this->doctor)->create(['service_id' => $this->service->id]);

    $this->actingAs(User::factory()->doctor($this->doctor)->create())
        ->get(PatientResource::getUrl('view', ['record' => $entry->patient_id]))
        ->assertOk();
});

describe('visit history on the patient profile', function () {
    beforeEach(function () {
        $this->patient = Patient::factory()->create();
        $this->ownVisit = Visit::factory()->for(QueueEntry::factory()->for($this->patient)->for($this->doctor)->state(['service_id' => $this->service->id]))->create();
        $this->otherVisit = Visit::factory()->for(QueueEntry::factory()->for($this->patient))->create();
    });

    it('shows a doctor only their own visits', function () {
        $this->actingAs(User::factory()->doctor($this->doctor)->create());

        Livewire::test(VisitsRelationManager::class, ['ownerRecord' => $this->patient, 'pageClass' => ViewPatient::class])
            ->assertCanSeeTableRecords([$this->ownVisit])
            ->assertCanNotSeeTableRecords([$this->otherVisit]);
    });

    it('is hidden from receptionists', function () {
        $this->actingAs($this->receptionist);

        expect(VisitsRelationManager::canViewForRecord($this->patient, ViewPatient::class))->toBeFalse();
    });

    it('is shown to admins', function () {
        $this->actingAs(User::factory()->admin()->create());

        expect(VisitsRelationManager::canViewForRecord($this->patient, ViewPatient::class))->toBeTrue();
    });
});

it('renders the queue in Arabic and English', function () {
    QueueEntry::factory()->for($this->doctor)->create(['service_id' => $this->service->id]);

    $this->actingAs($this->receptionist)
        ->get(QueueEntryResource::getUrl('index'))
        ->assertOk()
        ->assertSee('قائمة الانتظار')
        ->assertSee('في الانتظار');

    $this->receptionist->update(['locale' => 'en']);

    $this->actingAs($this->receptionist->fresh())
        ->get(QueueEntryResource::getUrl('index'))
        ->assertSee('Waiting queue')
        ->assertSee('Waiting');
});
