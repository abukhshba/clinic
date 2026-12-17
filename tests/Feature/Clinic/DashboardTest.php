<?php

use App\Enums\AppointmentStatus;
use App\Enums\QueueStatus;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\DoctorDayStats;
use App\Filament\Widgets\TodayAppointments;
use App\Filament\Widgets\TodayQueue;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    app()->setLocale('en');

    $this->doctorA = Doctor::factory()->workingEveryDay()->create(['name' => 'Dr Amal']);
    $this->doctorB = Doctor::factory()->workingEveryDay()->create(['name' => 'Dr Bassem']);
    $this->receptionist = User::factory()->create(['locale' => 'en']);

    /** Today's queue entry for a doctor, in a given status. */
    $this->entry = fn (Doctor $doctor, QueueStatus $status, string $patient, int $number): QueueEntry => QueueEntry::factory()
        ->for($doctor)
        ->for(Patient::factory()->create(['name' => $patient]))
        ->create([
            'service_id' => Service::factory()->for($doctor)->create()->id,
            'status' => $status,
            'queue_number' => $number,
            'checked_in_at' => now()->subMinutes(60 - $number),
            'consultation_started_at' => $status === QueueStatus::Waiting || $status === QueueStatus::Cancelled ? null : now()->subMinutes(10),
        ]);

    $this->completed = ($this->entry)($this->doctorA, QueueStatus::Completed, 'Completed Patient', 1);
    $this->inside = ($this->entry)($this->doctorA, QueueStatus::InConsultation, 'Inside Patient', 2);
    $this->next = ($this->entry)($this->doctorA, QueueStatus::Waiting, 'Next Patient', 3);
    $this->later = ($this->entry)($this->doctorA, QueueStatus::Waiting, 'Later Patient', 4);
    $this->cancelled = ($this->entry)($this->doctorA, QueueStatus::Cancelled, 'Cancelled Patient', 5);
    $this->otherDoctorsPatient = ($this->entry)($this->doctorB, QueueStatus::Waiting, 'Bassem Patient', 1);
});

it('shows reception one tab per doctor, with the number waiting', function () {
    $this->actingAs($this->receptionist)
        ->get(Dashboard::getUrl())
        ->assertOk()
        ->assertSeeInOrder(['Dr Amal', '2', 'Dr Bassem', '1']);
});

it('switches every widget to the doctor whose tab is clicked', function () {
    $this->actingAs($this->receptionist);

    Livewire::test(Dashboard::class)
        ->call('selectDoctor', $this->doctorB->id)
        ->assertSet('filters', ['doctor' => $this->doctorB->id]);

    Livewire::test(TodayQueue::class, ['pageFilters' => ['doctor' => $this->doctorB->id]])
        ->assertCanSeeTableRecords([$this->otherDoctorsPatient])
        ->assertCanNotSeeTableRecords([$this->next, $this->inside]);
});

it('shows the doctor\'s day: waiting, with the doctor, next, seen and total', function () {
    $this->actingAs($this->receptionist);

    Livewire::test(DoctorDayStats::class, ['pageFilters' => ['doctor' => $this->doctorA->id]])
        ->assertSeeInOrder([
            'Waiting', '2',
            'Next', 'Next Patient',
            'With the doctor now', 'Inside Patient',
            'Seen today', '1',
            'Patients today', '4', '1 cancelled',
        ]);
});

it('colours the queue: green inside, yellow next, gray waiting, blue completed, red cancelled', function () {
    $this->actingAs($this->receptionist);

    $html = Livewire::test(TodayQueue::class, ['pageFilters' => ['doctor' => $this->doctorA->id]])
        ->assertCanSeeTableRecords([$this->completed, $this->inside, $this->next, $this->later, $this->cancelled])
        ->html();

    $classOf = function (QueueEntry $entry) use ($html): string {
        preg_match('/wire:key="[^"]*\.table\.records\.'.$entry->id.'"[^>]*?\sclass="([^"]*)"/', $html, $match);

        return $match[1] ?? '';
    };

    expect($classOf($this->inside))->toContain('queue-row-in-consultation')
        ->and($classOf($this->next))->toContain('queue-row-next')
        ->and($classOf($this->later))->toContain('queue-row-waiting')
        ->and($classOf($this->completed))->toContain('queue-row-completed')
        ->and($classOf($this->cancelled))->toContain('queue-row-cancelled');
});

it('lets reception run the queue from the dashboard', function () {
    $this->actingAs($this->receptionist);

    Livewire::test(TodayQueue::class, ['pageFilters' => ['doctor' => $this->doctorA->id]])
        ->callAction(TestAction::make('cancelQueueEntry')->table($this->later))
        ->callAction(TestAction::make('walkIn')->table(), [
            'patient_id' => Patient::factory()->create()->id,
            'service_id' => Service::factory()->for($this->doctorA)->create()->id,
            'amount' => '200',
        ])
        ->assertHasNoFormErrors();

    expect($this->later->fresh()->status)->toBe(QueueStatus::Cancelled)
        ->and(QueueEntry::query()->where('doctor_id', $this->doctorA->id)->max('queue_number'))->toBe(6);
});

it('lists today\'s appointments not arrived yet and checks them in', function () {
    $this->actingAs($this->receptionist);
    $booked = Appointment::factory()->for($this->doctorA)->create(['appointment_date' => today()]);
    $tomorrow = Appointment::factory()->for($this->doctorA)->create(['appointment_date' => today()->addDay()]);

    Livewire::test(TodayAppointments::class, ['pageFilters' => ['doctor' => $this->doctorA->id]])
        ->assertCanSeeTableRecords([$booked])
        ->assertCanNotSeeTableRecords([$tomorrow])
        ->callAction(TestAction::make('checkIn')->table($booked), [
            'service_id' => Service::factory()->for($this->doctorA)->create()->id,
            'amount' => '200',
        ])
        ->assertHasNoFormErrors();

    expect($booked->fresh()->status)->toBe(AppointmentStatus::CheckedIn);
});

it('shows a doctor only their own day, whatever tab is asked for', function () {
    $this->actingAs(User::factory()->doctor($this->doctorA)->create(['locale' => 'en']));

    $this->get(Dashboard::getUrl())->assertOk()->assertDontSee('Dr Bassem');

    Livewire::test(TodayQueue::class, ['pageFilters' => ['doctor' => $this->doctorB->id]])
        ->assertCanSeeTableRecords([$this->next])
        ->assertCanNotSeeTableRecords([$this->otherDoctorsPatient]);
});

it('shows no money on the dashboard', function () {
    Payment::factory()->for($this->next)->create(['amount' => '987.00']);
    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']));

    $this->get(Dashboard::getUrl())->assertOk()->assertDontSee('Revenue');

    Livewire::test(DoctorDayStats::class, ['pageFilters' => ['doctor' => $this->doctorA->id]])
        ->assertDontSee('987.00');
});

it('renders in Arabic', function () {
    $this->receptionist->update(['locale' => 'ar']);

    $this->actingAs($this->receptionist->fresh())
        ->get(Dashboard::getUrl())
        ->assertOk()
        ->assertSee('لوحة التحكم')
        ->assertSee('Dr Amal');
});

describe('default service', function () {
    beforeEach(function () {
        $this->followUp = Service::factory()->for($this->doctorA)->create(['name' => 'استشارة']);
        $this->examination = Service::factory()->for($this->doctorA)->create(['name' => 'كشف']);
        $this->actingAs($this->receptionist);
    });

    it('selects كشف when checking in an appointment', function () {
        $booked = Appointment::factory()->for($this->doctorA)->create(['appointment_date' => today()]);

        Livewire::test(TodayAppointments::class, ['pageFilters' => ['doctor' => $this->doctorA->id]])
            ->mountAction(TestAction::make('checkIn')->table($booked))
            ->assertSchemaStateSet(['service_id' => $this->examination->id], 'mountedActionSchema0');
    });

    it('selects كشف for a walk-in, and again when the doctor is changed', function () {
        $doctorBExamination = Service::factory()->for($this->doctorB)->create(['name' => 'كشف']);

        Livewire::test(TodayQueue::class, ['pageFilters' => ['doctor' => $this->doctorA->id]])
            ->mountAction(TestAction::make('walkIn')->table())
            ->assertSchemaStateSet(['service_id' => $this->examination->id], 'mountedActionSchema0')
            ->fillForm(['doctor_id' => $this->doctorB->id], 'mountedActionSchema0')
            ->assertSchemaStateSet(['service_id' => $doctorBExamination->id], 'mountedActionSchema0');
    });

    it('falls back to the first active service when the doctor has no كشف', function () {
        $this->examination->update(['is_active' => false]);
        $firstActive = Service::query()->where('doctor_id', $this->doctorA->id)->where('is_active', true)->orderBy('id')->value('id');

        expect(Service::defaultIdFor($this->doctorA->id))->toBe($firstActive);
    });
});
