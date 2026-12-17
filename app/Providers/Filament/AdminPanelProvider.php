<?php

namespace App\Providers\Filament;

use App\Enums\Locale;
use App\Http\Middleware\SetLocale;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName(fn (): string => __('clinic.brand'))
            ->colors([
                'primary' => Color::Teal,
            ])
            // Readable in Arabic and Latin scripts alike.
            ->font('Cairo')
            ->userMenuItems(self::languageSwitchActions())
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): View => view('filament.queue-row-styles'),
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): View => view('filament.language-switcher'),
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                // Panel routes do not use the "web" group, so the language is set here as well.
                SetLocale::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /**
     * One user-menu entry per other language; choosing it saves the language on the signed-in user only.
     *
     * @return array<Action>
     */
    protected static function languageSwitchActions(): array
    {
        return collect(Locale::cases())
            ->map(fn (Locale $locale): Action => Action::make("locale_{$locale->value}")
                ->label($locale->getLabel())
                ->icon(Heroicon::OutlinedLanguage)
                ->url(fn (): string => route('locale.update', $locale))
                ->postToUrl()
                ->hidden(fn (): bool => app()->getLocale() === $locale->value))
            ->all();
    }
}
