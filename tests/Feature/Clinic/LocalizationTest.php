<?php

use App\Enums\Locale;
use App\Filament\Resources\Patients\PatientResource;
use App\Models\User;
use Filament\Facades\Filament;

it('shows guests the Arabic right-to-left login page by default', function () {
    $this->get(Filament::getLoginUrl())
        ->assertOk()
        ->assertSee('lang="ar"', escape: false)
        ->assertSee('dir="rtl"', escape: false);
});

it('lets guests switch the login page to English', function () {
    $this->post(route('locale.update', 'en'))->assertRedirect();

    $this->get(Filament::getLoginUrl())
        ->assertSee('lang="en"', escape: false)
        ->assertSee('dir="ltr"', escape: false);
});

it('rejects unsupported languages', function () {
    $this->post(route('locale.update', 'fr'))->assertNotFound();
});

it('renders the dashboard in each user\'s own language', function () {
    $arabicUser = User::factory()->create();
    $englishUser = User::factory()->create();

    $this->actingAs($englishUser)->post(route('locale.update', 'en'));

    expect($englishUser->fresh()->locale)->toBe(Locale::English)
        ->and($arabicUser->fresh()->locale)->toBe(Locale::Arabic);

    $this->actingAs($englishUser->fresh())
        ->get(PatientResource::getUrl('index'))
        ->assertSee('dir="ltr"', escape: false)
        ->assertSee('Patients');

    $this->actingAs($arabicUser)
        ->get(PatientResource::getUrl('index'))
        ->assertSee('dir="rtl"', escape: false)
        ->assertSee('المرضى');
});

it('keeps a user\'s language after signing in again', function () {
    $user = User::factory()->create(['locale' => Locale::English]);

    // A fresh session (no guest choice) must still use the saved preference.
    $this->actingAs($user)
        ->get(PatientResource::getUrl('index'))
        ->assertSee('lang="en"', escape: false);
});
