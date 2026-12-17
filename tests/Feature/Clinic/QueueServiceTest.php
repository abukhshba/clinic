<?php

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\QueueStatus;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use App\Services\AppointmentService;
use App\Services\QueueService;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    // The error messages asserted below are the English translations.
    app()->setLocale('en');

    $this->queue = app(QueueService::class);
    $this->doctor = Doctor::factory()->workingEveryDay()->create();
    $this->service = Service::factory()->for($this->doctor)->create();

    $this->walkIn = fn (array $overrides = []) => $this->queue->checkInWalkIn([
        'patient_id' => Patient::factory()->create()->id,
        'doctor_id' => $this->doctor->id,
        'service_id' => $this->service->id,
        'amount' => '250',
        ...$overrides,
    ]);
});

describe('appointment check-in', function () {
    beforeEach(function () {
        $this->appointment = Appointment::factory()->for($this->doctor)->create(['appointment_date' => today()]);
    });

    it('puts the patient in the doctor\'s queue and marks the appointment as arrived', function () {
        $receptionist = User::factory()->create();

        $entry = $this->queue->checkInAppointment($this->appointment, [
            'service_id' => $this->service->id,
            'amount' => '300.50',
            'payment_method' => PaymentMethod::Cash->value,
        ], $receptionist);

        expect($entry)
            ->patient_id->toBe($this->appointment->patient_id)
            ->doctor_id->toBe($this->doctor->id)
            ->appointment_id->toBe($this->appointment->id)
            ->queue_number->toBe(1)
            ->status->toBe(QueueStatus::Waiting)
            ->amount->toBe('300.50')
            ->created_by->toBe($receptionist->id)
            ->consultation_started_at->toBeNull()
            ->and($this->appointment->fresh()->status)->toBe(AppointmentStatus::CheckedIn)
            ->and($entry->payments()->sole())
            ->amount->toBe('300.50')
            ->payment_method->toBe(PaymentMethod::Cash)
            ->received_by->toBe($receptionist->id);
    });

    it('does not check the same appointment in twice', function () {
        $this->queue->checkInAppointment($this->appointment, ['service_id' => $this->service->id, 'amount' => 100]);

        expect(fn () => $this->queue->checkInAppointment($this->appointment, ['service_id' => $this->service->id, 'amount' => 100]))
            ->toThrow(ValidationException::class, 'already been checked in')
            ->and(QueueEntry::count())->toBe(1);
    });

    it('only checks in today\'s booked appointments', function (array $attributes) {
        $this->appointment->update($attributes);

        $this->queue->checkInAppointment($this->appointment, ['service_id' => $this->service->id, 'amount' => 100]);
    })->with([
        'tomorrow' => [['appointment_date' => today()->addDay()]],
        'cancelled' => [['status' => AppointmentStatus::Cancelled]],
        'no-show' => [['status' => AppointmentStatus::NoShow]],
    ])->throws(ValidationException::class, 'Only today\'s booked appointments');

    it('keeps the arrived appointment\'s time slot taken', function () {
        $this->queue->checkInAppointment($this->appointment, ['service_id' => $this->service->id, 'amount' => 100]);

        app(AppointmentService::class)->create([
            'patient_id' => Patient::factory()->create()->id,
            'doctor_id' => $this->doctor->id,
            'appointment_date' => today()->toDateString(),
            'start_time' => '17:00',
            'end_time' => '17:30',
        ]);
    })->throws(ValidationException::class, 'already has an appointment');
});

describe('walk-in check-in', function () {
    it('joins the same queue as appointment patients, without an appointment', function () {
        $appointment = Appointment::factory()->for($this->doctor)->create(['appointment_date' => today()]);
        $this->queue->checkInAppointment($appointment, ['service_id' => $this->service->id, 'amount' => 100]);

        $walkIn = ($this->walkIn)();

        expect($walkIn->appointment_id)->toBeNull()
            ->and($walkIn->isWalkIn())->toBeTrue()
            ->and($walkIn->queue_number)->toBe(2)
            ->and($walkIn->payments()->exists())->toBeFalse();
    });

    it('rejects a service of another doctor or an inactive service', function (Closure $makeService) {
        ($this->walkIn)(['service_id' => $makeService($this->doctor)->id]);
    })->with([
        'other doctor' => [fn () => Service::factory()->create()],
        'inactive' => [fn (Doctor $doctor) => Service::factory()->for($doctor)->create(['is_active' => false])],
    ])->throws(ValidationException::class, 'not an active service of this doctor');

    it('rejects inactive doctors', function () {
        $this->doctor->update(['is_active' => false]);

        ($this->walkIn)();
    })->throws(ValidationException::class, 'inactive');

    it('rejects a negative amount', function () {
        ($this->walkIn)(['amount' => -5]);
    })->throws(ValidationException::class);

    it('keeps patients who share a phone number apart', function () {
        $mother = Patient::factory()->create(['phone' => '01012345678']);
        $child = Patient::factory()->create(['phone' => '01012345678']);

        $motherEntry = ($this->walkIn)(['patient_id' => $mother->id]);
        $childEntry = ($this->walkIn)(['patient_id' => $child->id]);

        expect($motherEntry->patient->is($mother))->toBeTrue()
            ->and($childEntry->patient->is($child))->toBeTrue()
            ->and([$motherEntry->queue_number, $childEntry->queue_number])->toBe([1, 2]);
    });
});

describe('queue numbers', function () {
    it('are independent per doctor', function () {
        $otherDoctor = Doctor::factory()->create();
        $otherService = Service::factory()->for($otherDoctor)->create();

        ($this->walkIn)();
        ($this->walkIn)();
        $otherEntry = ($this->walkIn)(['doctor_id' => $otherDoctor->id, 'service_id' => $otherService->id]);

        expect($otherEntry->queue_number)->toBe(1);
    });

    it('restart every day', function () {
        ($this->walkIn)();
        ($this->walkIn)();

        $this->travelTo(now()->addDay());

        expect(($this->walkIn)()->queue_number)->toBe(1);
    });
});

describe('consultation', function () {
    beforeEach(function () {
        $this->entry = ($this->walkIn)();
    });

    it('opens a visit when it starts', function () {
        $visit = $this->queue->startConsultation($this->entry);

        expect($visit)
            ->queue_entry_id->toBe($this->entry->id)
            ->patient_id->toBe($this->entry->patient_id)
            ->doctor_id->toBe($this->doctor->id)
            ->status->toBe(VisitStatus::InProgress)
            ->started_at->not->toBeNull()
            ->and($this->entry->fresh())
            ->status->toBe(QueueStatus::InConsultation)
            ->consultation_started_at->toEqual($visit->started_at);
    });

    it('cannot be started twice for the same queue entry', function () {
        $this->queue->startConsultation($this->entry);

        expect(fn () => $this->queue->startConsultation($this->entry))
            ->toThrow(ValidationException::class, 'no longer waiting')
            ->and(Visit::count())->toBe(1);
    });

    it('lets a doctor see one patient at a time', function () {
        $this->queue->startConsultation($this->entry);

        $this->queue->startConsultation(($this->walkIn)());
    })->throws(ValidationException::class, 'still in a consultation');

    it('closes the visit and the queue entry together, with the doctor\'s notes', function () {
        $this->queue->startConsultation($this->entry);

        $visit = $this->queue->completeConsultation($this->entry, [
            'notes' => 'BP normal. Follow up in 2 weeks.',
            'visit_type' => VisitType::FollowUp->value,
        ]);

        expect($visit)
            ->status->toBe(VisitStatus::Completed)
            ->notes->toBe('BP normal. Follow up in 2 weeks.')
            ->visit_type->toBe(VisitType::FollowUp)
            ->and($this->entry->fresh())
            ->status->toBe(QueueStatus::Completed)
            ->consultation_completed_at->toEqual($visit->completed_at);
    });

    it('cannot complete a consultation that has not started', function () {
        $this->queue->completeConsultation($this->entry);
    })->throws(ValidationException::class, 'not in a consultation');

    it('measures waiting, consultation and total time from the real timestamps', function () {
        $this->travel(12)->minutes();
        $this->queue->startConsultation($this->entry);
        $this->travel(8)->minutes();
        $this->queue->completeConsultation($this->entry);

        expect($this->entry->fresh())
            ->waitingMinutes()->toBe(12)
            ->consultationMinutes()->toBe(8)
            ->totalMinutes()->toBe(20);
    });
});

describe('cancelling', function () {
    it('keeps the cancelled entry on record', function () {
        $entry = ($this->walkIn)();

        $this->queue->cancel($entry);

        expect($entry->fresh()->status)->toBe(QueueStatus::Cancelled);
    });

    it('is not allowed once the consultation has started', function () {
        $entry = ($this->walkIn)();
        $this->queue->startConsultation($entry);

        $this->queue->cancel($entry);
    })->throws(ValidationException::class, 'no longer waiting');
});

it('runs two doctors\' consultations at the same time', function () {
    $otherDoctor = Doctor::factory()->create();
    $otherService = Service::factory()->for($otherDoctor)->create();

    $first = ($this->walkIn)();
    $second = ($this->walkIn)(['doctor_id' => $otherDoctor->id, 'service_id' => $otherService->id]);

    $this->queue->startConsultation($first);
    $this->queue->startConsultation($second);

    expect(QueueEntry::where('status', QueueStatus::InConsultation)->count())->toBe(2);

    $this->queue->completeConsultation($second);

    expect($first->fresh()->status)->toBe(QueueStatus::InConsultation)
        ->and($second->fresh()->status)->toBe(QueueStatus::Completed);
});

it('protects queue history from deletion', function () {
    $entry = ($this->walkIn)();

    $entry->patient->delete();
})->throws(QueryException::class);
