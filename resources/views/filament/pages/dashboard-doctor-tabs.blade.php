{{-- One tab per doctor; the badge is the number of patients waiting. A green icon means a patient is with the doctor now. --}}
<x-filament::tabs :label="__('dashboard.doctors')">
    @foreach ($doctors as $doctor)
        <x-filament::tabs.item
            :active="$doctor['id'] === $activeDoctorId"
            wire:click="selectDoctor({{ $doctor['id'] }})"
            :icon="$doctor['busy'] ? 'heroicon-s-user' : 'heroicon-o-user'"
            :icon-color="$doctor['busy'] ? 'success' : 'gray'"
            :badge="$doctor['waiting'] ?: null"
            badge-color="gray"
            :badge-tooltip="__('dashboard.waiting')"
        >
            {{ $doctor['name'] }}
        </x-filament::tabs.item>
    @endforeach
</x-filament::tabs>
