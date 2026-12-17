<?php

use App\Enums\Gender;
use App\Enums\PregnancyStatus;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Pregnancy;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\Visit;
use App\Services\PregnancyService;
use App\Services\QueueService;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    app()->setLocale('en');

    $this->pregnancies = app(PregnancyService::class);
    $this->patient = Patient::factory()->create(['gender' => Gender::Female]);
    $this->doctor = Doctor::factory()->workingEveryDay()->handlesPregnancies()->create();

    /** A visit in progress for the patient, as created by starting a consultation. */
    $this->visitInProgress = function (?Patient $patient = null): Visit {
        $entry = QueueEntry::factory()
            ->for($patient ?? $this->patient)
            ->for($this->doctor)
            ->create(['service_id' => Service::factory()->for($this->doctor)->create()->id]);

        return app(QueueService::class)->startConsultation($entry);
    };
});

describe('starting a pregnancy', function () {
    it('calculates the expected delivery date from the last menstrual period', function () {
        $pregnancy = $this->pregnancies->start($this->patient, ['last_menstrual_period' => '2026-10-01'], $this->doctor->id);

        expect($pregnancy)
            ->status->toBe(PregnancyStatus::Ongoing)
            ->doctor_id->toBe($this->doctor->id)
            ->and($pregnancy->expected_delivery_date->toDateString())->toBe('2027-07-08');
    });

    it('keeps an expected delivery date entered by the doctor', function () {
        $pregnancy = $this->pregnancies->start($this->patient, [
            'last_menstrual_period' => '2026-10-01',
            'expected_delivery_date' => '2027-07-15',
        ]);

        expect($pregnancy->expected_delivery_date->toDateString())->toBe('2027-07-15');
    });

    it('needs the last menstrual period or the expected delivery date', function () {
        $this->pregnancies->start($this->patient, ['notes' => 'No dates']);
    })->throws(ValidationException::class, 'last menstrual period or the expected delivery date');

    it('rejects a second ongoing pregnancy', function () {
        $this->pregnancies->start($this->patient, ['last_menstrual_period' => '2026-10-01']);

        expect(fn () => $this->pregnancies->start($this->patient, ['last_menstrual_period' => '2026-11-01']))
            ->toThrow(ValidationException::class, 'already has an ongoing pregnancy')
            ->and($this->patient->pregnancies()->count())->toBe(1);
    });

    it('starts a new pregnancy once the previous one is closed, without changing it', function () {
        $first = $this->pregnancies->start($this->patient, ['last_menstrual_period' => '2025-01-10', 'notes' => 'First']);
        $this->pregnancies->close($first, PregnancyStatus::Completed);

        $second = $this->pregnancies->start($this->patient, ['last_menstrual_period' => '2026-10-01']);

        expect($first->fresh())
            ->status->toBe(PregnancyStatus::Completed)
            ->notes->toBe('First')
            ->and($first->fresh()->last_menstrual_period->toDateString())->toBe('2025-01-10')
            ->and($this->patient->ongoingPregnancy->is($second))->toBeTrue();
    });

    it('is not available for male patients', function () {
        $this->pregnancies->start(Patient::factory()->create(['gender' => Gender::Male]), ['last_menstrual_period' => '2026-10-01']);
    })->throws(ValidationException::class, 'cannot be added for this patient');

    it('only closes an ongoing pregnancy', function () {
        $pregnancy = Pregnancy::factory()->for($this->patient)->completed()->create();

        $this->pregnancies->close($pregnancy, PregnancyStatus::Cancelled);
    })->throws(ValidationException::class, 'no longer ongoing');
});

describe('pregnancy follow-ups', function () {
    beforeEach(function () {
        $this->pregnancy = $this->pregnancies->start($this->patient, ['last_menstrual_period' => today()->subWeeks(20)->toDateString()]);
    });

    it('links the follow-up to the pregnancy and the current visit', function () {
        $visit = ($this->visitInProgress)();

        $followup = $this->pregnancies->addFollowup($this->pregnancy, $visit, [
            'blood_pressure' => '110/70',
            'weight' => '64.5',
            'symptoms' => 'Mild nausea',
        ]);

        expect($followup)
            ->pregnancy_id->toBe($this->pregnancy->id)
            ->visit_id->toBe($visit->id)
            ->blood_pressure->toBe('110/70')
            ->weight->toBe('64.50')
            ->and($followup->followup_date->toDateString())->toBe($visit->started_at->toDateString());
    });

    it('rejects a visit that is already completed', function () {
        $visit = Visit::factory()->for(QueueEntry::factory()->for($this->patient))->create();

        $this->pregnancies->addFollowup($this->pregnancy, $visit, []);
    })->throws(ValidationException::class, 'still in progress');

    it('rejects a visit of another patient', function () {
        $visit = ($this->visitInProgress)(Patient::factory()->create());

        $this->pregnancies->addFollowup($this->pregnancy, $visit, []);
    })->throws(ValidationException::class, 'another patient');

    it('rejects a closed pregnancy', function () {
        $visit = ($this->visitInProgress)();
        $this->pregnancies->close($this->pregnancy, PregnancyStatus::Completed);

        $this->pregnancies->addFollowup($this->pregnancy->fresh(), $visit, []);
    })->throws(ValidationException::class, 'no longer ongoing');

    it('records one follow-up per visit', function () {
        $visit = ($this->visitInProgress)();
        $this->pregnancies->addFollowup($this->pregnancy, $visit, ['notes' => 'First']);

        expect(fn () => $this->pregnancies->addFollowup($this->pregnancy, $visit, ['notes' => 'Again']))
            ->toThrow(ValidationException::class, 'already recorded')
            ->and($this->pregnancy->followups()->count())->toBe(1);
    });

    it('validates the blood pressure format', function () {
        $this->pregnancies->addFollowup($this->pregnancy, ($this->visitInProgress)(), ['blood_pressure' => '120-80']);
    })->throws(ValidationException::class, 'systolic/diastolic');
});
