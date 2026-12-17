<?php

use App\Enums\Gender;
use App\Enums\PregnancyStatus;
use App\Enums\VisitStatus;
use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Filament\Resources\Patients\PatientResource;
use App\Filament\Resources\Patients\RelationManagers\PregnanciesRelationManager;
use App\Filament\Resources\Patients\RelationManagers\PregnancyFollowupsRelationManager;
use App\Filament\Widgets\TodayQueue;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Pregnancy;
use App\Models\PregnancyFollowup;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    app()->setLocale('en');

    $this->obgyn = Doctor::factory()->workingEveryDay()->handlesPregnancies()->create();
    $this->doctorUser = User::factory()->doctor($this->obgyn)->create(['locale' => 'en']);
    $this->patient = Patient::factory()->create([
        'gender' => Gender::Female,
        'medical_history' => 'Penicillin allergy',
    ]);

    /** Check the patient in with the OB/GYN (today). */
    $this->checkIn = fn (): QueueEntry => QueueEntry::factory()
        ->for($this->patient)
        ->for($this->obgyn)
        ->create(['service_id' => Service::factory()->for($this->obgyn)->create()->id]);
});

it('runs a pregnancy from the first visit to a second pregnancy', function () {
    $this->actingAs($this->doctorUser);
    $firstEntry = ($this->checkIn)();

    // The doctor opens the profile and sees the medical history.
    $this->get(PatientResource::getUrl('view', ['record' => $this->patient]))
        ->assertOk()
        ->assertSee('Penicillin allergy');

    // Starts the consultation, then a pregnancy, then records a follow-up during the same visit.
    Livewire::test(TodayQueue::class)
        ->callAction(TestAction::make('startConsultation')->table($firstEntry))
        ->callAction(TestAction::make('startPregnancy')->table($firstEntry->fresh()), [
            'last_menstrual_period' => today()->subWeeks(10)->toDateString(),
            'expected_delivery_date' => today()->subWeeks(10)->addDays(280)->toDateString(),
        ])
        ->assertHasNoFormErrors()
        ->callAction(TestAction::make('addPregnancyFollowup')->table($firstEntry->fresh()), [
            'blood_pressure' => '115/75',
            'weight' => '62',
            'notes' => 'Heartbeat seen on ultrasound.',
        ])
        ->assertHasNoFormErrors()
        ->assertActionHidden(TestAction::make('addPregnancyFollowup')->table($firstEntry->fresh()))
        ->callAction(TestAction::make('completeConsultation')->table($firstEntry->fresh()), ['notes' => 'Early pregnancy, all normal.']);

    $firstPregnancy = Pregnancy::sole();
    $firstVisit = $firstEntry->fresh()->visit;

    expect($firstPregnancy)
        ->patient_id->toBe($this->patient->id)
        ->doctor_id->toBe($this->obgyn->id)
        ->status->toBe(PregnancyStatus::Ongoing)
        ->and($firstVisit->status)->toBe(VisitStatus::Completed)
        ->and(PregnancyFollowup::sole())
        ->pregnancy_id->toBe($firstPregnancy->id)
        ->visit_id->toBe($firstVisit->id)
        ->notes->toBe('Heartbeat seen on ultrasound.');

    // The pregnancy ends; a later pregnancy is started from the profile.
    Livewire::test(PregnanciesRelationManager::class, ['ownerRecord' => $this->patient, 'pageClass' => ViewPatient::class])
        ->callAction(TestAction::make('closePregnancy')->table($firstPregnancy), ['status' => PregnancyStatus::Completed->value])
        ->assertHasNoFormErrors();

    Livewire::test(ViewPatient::class, ['record' => $this->patient->id])
        ->callAction('startPregnancy', ['last_menstrual_period' => today()->subWeeks(6)->toDateString()])
        ->assertHasNoFormErrors();

    $secondPregnancy = $this->patient->fresh()->ongoingPregnancy;
    $secondEntry = ($this->checkIn)();

    Livewire::test(TodayQueue::class)
        ->callAction(TestAction::make('startConsultation')->table($secondEntry))
        ->callAction(TestAction::make('addPregnancyFollowup')->table($secondEntry->fresh()), ['weight' => '58'])
        ->assertHasNoFormErrors();

    // Each pregnancy keeps its own follow-ups; the first one is unchanged.
    expect($secondPregnancy->isNot($firstPregnancy))->toBeTrue()
        ->and($firstPregnancy->fresh()->status)->toBe(PregnancyStatus::Completed)
        ->and($firstPregnancy->followups()->pluck('visit_id')->all())->toBe([$firstVisit->id])
        ->and($secondPregnancy->followups()->pluck('visit_id')->all())->toBe([$secondEntry->fresh()->visit->id]);

    // Both pregnancies and all follow-ups stay visible in the history.
    Livewire::test(PregnanciesRelationManager::class, ['ownerRecord' => $this->patient, 'pageClass' => ViewPatient::class])
        ->assertCanSeeTableRecords([$firstPregnancy, $secondPregnancy]);

    Livewire::test(PregnancyFollowupsRelationManager::class, ['ownerRecord' => $this->patient, 'pageClass' => ViewPatient::class])
        ->assertCanSeeTableRecords(PregnancyFollowup::all());
});

it('lets the visit be completed without a pregnancy follow-up', function () {
    $this->actingAs($this->doctorUser);
    Pregnancy::factory()->for($this->patient)->create();
    $entry = ($this->checkIn)();

    Livewire::test(TodayQueue::class)
        ->callAction(TestAction::make('startConsultation')->table($entry))
        ->callAction(TestAction::make('completeConsultation')->table($entry->fresh()), ['notes' => 'Cold, nothing pregnancy related.'])
        ->assertHasNoFormErrors();

    expect($entry->fresh()->visit->status)->toBe(VisitStatus::Completed)
        ->and(PregnancyFollowup::count())->toBe(0);
});

it('lets the doctor keep medical history notes exactly as written', function () {
    ($this->checkIn)();
    $this->actingAs($this->doctorUser);

    Livewire::test(ViewPatient::class, ['record' => $this->patient->id])
        ->callAction('editMedicalHistory', ['medical_history' => "Asthma\nحساسية من البنسلين"])
        ->assertHasNoFormErrors();

    expect($this->patient->fresh()->medical_history)->toBe("Asthma\nحساسية من البنسلين");
});

describe('who sees the medical record', function () {
    beforeEach(function () {
        ($this->checkIn)();
        Pregnancy::factory()->for($this->patient)->create();
    });

    it('hides medical history and pregnancies from receptionists', function () {
        $this->actingAs(User::factory()->create(['locale' => 'en']));

        $this->get(PatientResource::getUrl('view', ['record' => $this->patient]))
            ->assertOk()
            ->assertDontSee('Penicillin allergy');

        Livewire::test(ViewPatient::class, ['record' => $this->patient->id])
            ->assertActionHidden('editMedicalHistory')
            ->assertActionHidden('startPregnancy');

        expect(PregnanciesRelationManager::canViewForRecord($this->patient, ViewPatient::class))->toBeFalse()
            ->and(PregnancyFollowupsRelationManager::canViewForRecord($this->patient, ViewPatient::class))->toBeFalse();
    });

    it('hides pregnancy tools from a doctor who does not follow pregnancies', function () {
        $pediatrician = Doctor::factory()->workingEveryDay()->create();
        QueueEntry::factory()->for($this->patient)->for($pediatrician)
            ->create(['service_id' => Service::factory()->for($pediatrician)->create()->id]);
        $this->actingAs(User::factory()->doctor($pediatrician)->create(['locale' => 'en']));

        $this->get(PatientResource::getUrl('view', ['record' => $this->patient]))
            ->assertOk()
            ->assertSee('Penicillin allergy');

        expect(PregnanciesRelationManager::canViewForRecord($this->patient, ViewPatient::class))->toBeFalse();
    });

    it('hides the record from a doctor who has never seen the patient', function () {
        $otherObgyn = Doctor::factory()->handlesPregnancies()->create();
        $this->actingAs(User::factory()->doctor($otherObgyn)->create());

        $this->get(PatientResource::getUrl('view', ['record' => $this->patient]))->assertNotFound();
    });
});

it('does not offer pregnancies for male patients', function () {
    $this->patient->update(['gender' => Gender::Male]);
    ($this->checkIn)();
    $this->actingAs($this->doctorUser);

    Livewire::test(ViewPatient::class, ['record' => $this->patient->id])
        ->assertActionHidden('startPregnancy');
});

it('renders the patient profile in Arabic', function () {
    Pregnancy::factory()->for($this->patient)->create();
    ($this->checkIn)();
    $this->doctorUser->update(['locale' => 'ar']);

    $this->actingAs($this->doctorUser->fresh())
        ->get(PatientResource::getUrl('view', ['record' => $this->patient]))
        ->assertOk()
        ->assertSee('الحمل الحالي')
        ->assertSee('التاريخ المرضي')
        ->assertSee('Penicillin allergy');
});
