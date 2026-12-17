<?php

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Database\QueryException;

it('allows several patients to share a phone number', function () {
    Patient::factory()->create(['phone' => '01012345678']);
    Patient::factory()->create(['phone' => '010 1234-5678']);

    expect(Patient::where('phone', '01012345678')->count())->toBe(2);
});

it('normalizes phone numbers', function () {
    expect(Patient::normalizePhone(' 010-1234 5678 '))->toBe('01012345678')
        ->and(Patient::normalizePhone('+20 10 1234 5678'))->toBe('+201012345678');
});

it('protects patients with appointments from deletion', function () {
    $appointment = Appointment::factory()->create();

    $appointment->patient->delete();
})->throws(QueryException::class);

it('protects doctors with appointments from deletion', function () {
    $appointment = Appointment::factory()->create();

    $appointment->doctor->delete();
})->throws(QueryException::class);

it('protects doctors with services from deletion', function () {
    $doctor = Doctor::factory()->create();
    $doctor->services()->create(['name' => 'Consultation']);

    $doctor->delete();
})->throws(QueryException::class);
