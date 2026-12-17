<?php

namespace App\Filament\Resources\Patients\Schemas;

use App\Models\Pregnancy;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Carbon;

/**
 * Pregnancy and follow-up fields. Rules are enforced by App\Services\PregnancyService.
 */
class PregnancyForm
{
    /**
     * @return array<Component>
     */
    public static function components(): array
    {
        return [
            DatePicker::make('last_menstrual_period')
                ->label(__('pregnancies.fields.last_menstrual_period'))
                ->native(false)
                ->maxDate(today())
                ->live()
                // Fill in the expected delivery date from the LMP (Naegele's rule) unless the doctor typed one.
                ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                    if ($state && blank($get('expected_delivery_date'))) {
                        $set('expected_delivery_date', Carbon::parse($state)->addDays(Pregnancy::GESTATION_DAYS)->toDateString());
                    }
                })
                ->requiredWithout('expected_delivery_date')
                ->validationMessages(['required_without' => __('pregnancies.errors.lmp_or_edd')]),
            DatePicker::make('expected_delivery_date')
                ->label(__('pregnancies.fields.expected_delivery_date'))
                ->native(false)
                ->helperText(__('pregnancies.edd_helper')),
            DatePicker::make('pregnancy_start_date')
                ->label(__('pregnancies.fields.pregnancy_start_date'))
                ->native(false)
                ->maxDate(today())
                ->helperText(__('pregnancies.start_date_helper')),
            Textarea::make('notes')
                ->label(__('pregnancies.fields.notes'))
                ->rows(3)
                ->columnSpanFull(),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function followupComponents(): array
    {
        return [
            DatePicker::make('followup_date')
                ->label(__('pregnancies.followup_fields.followup_date'))
                ->native(false)
                ->maxDate(today())
                ->default(today()),
            TextInput::make('blood_pressure')
                ->label(__('pregnancies.followup_fields.blood_pressure'))
                ->placeholder('120/80')
                ->regex('/^\d{2,3}\/\d{2,3}$/')
                ->validationMessages(['regex' => __('pregnancies.errors.blood_pressure_format')]),
            TextInput::make('weight')
                ->label(__('pregnancies.followup_fields.weight'))
                ->numeric()
                ->minValue(1)
                ->maxValue(400)
                ->suffix(__('pregnancies.kg')),
            Textarea::make('symptoms')
                ->label(__('pregnancies.followup_fields.symptoms'))
                ->rows(2)
                ->columnSpanFull(),
            Textarea::make('notes')
                ->label(__('pregnancies.followup_fields.notes'))
                ->rows(3)
                ->columnSpanFull(),
        ];
    }
}
