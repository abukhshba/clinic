{{-- Language links for guests on the login page; signed-in users switch from the user menu. --}}
<div style="display: flex; justify-content: center; gap: 1rem;">
    @foreach (\App\Enums\Locale::cases() as $locale)
        @if ($locale->value !== app()->getLocale())
            <form method="POST" action="{{ route('locale.update', $locale) }}">
                @csrf
                <x-filament::link tag="button" type="submit" icon="heroicon-o-language" :lang="$locale->value">
                    {{ $locale->getLabel() }}
                </x-filament::link>
            </form>
        @endif
    @endforeach
</div>
