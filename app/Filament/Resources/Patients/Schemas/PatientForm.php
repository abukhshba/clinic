<?php

namespace App\Filament\Resources\Patients\Schemas;

use App\Enums\Gender;
use App\Models\Patient;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * Only name and phone are required (Filament marks them with an asterisk); everything else is optional.
 */
class PatientForm
{
    /**
     * Two fields per row from small screens up (one per row on phones).
     */
    public const TWO_COLUMNS = ['default' => 1, 'sm' => 2];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components(self::components())
            ->columns(self::TWO_COLUMNS);
    }

    /**
     * Shared with the "new patient" modal of the patient picker.
     *
     * @return array<Component>
     */
    public static function components(): array
    {
        return [
            TextInput::make('name')
                ->label(__('patients.fields.name'))
                ->required()
                ->maxLength(255)
                ->autofocus(),
            TextInput::make('phone')
                ->label(__('patients.fields.phone'))
                ->tel()
                ->required()
                ->maxLength(30)
                ->helperText(__('patients.phone_helper')),
            Select::make('gender')
                ->label(__('patients.fields.gender'))
                ->options(Gender::class),
            DatePicker::make('date_of_birth')
                ->label(__('patients.fields.date_of_birth'))
                ->native(false)
                ->maxDate(now()),
            TextInput::make('address')
                ->label(__('patients.fields.address'))
                ->maxLength(255)
                ->columnSpanFull(),
            Textarea::make('notes')
                ->label(__('patients.fields.notes'))
                ->rows(3)
                ->columnSpanFull(),
        ];
    }

    /**
     * Patient picker for any form whose model has a `patient` relationship (appointments, queue entries).
     * Searches by phone or name and lists every patient sharing a phone, each labelled with name and phone.
     * A missing patient can be registered on the spot.
     */
    public static function patientSelect(): Select
    {
        return Select::make('patient_id')
            ->label(__('appointments.fields.patient'))
            ->relationship('patient', 'name')
            ->searchable()
            ->searchPrompt(__('appointments.patient_search_prompt'))
            ->getSearchResultsUsing(fn (string $search): array => Patient::query()
                ->where(function (Builder $query) use ($search): void {
                    $phone = Patient::normalizePhone($search);

                    $query->where('name', 'like', "%{$search}%")
                        ->when($phone !== '' && $phone !== '+', fn (Builder $query) => $query->orWhere('phone', 'like', "{$phone}%"));
                })
                ->orderBy('name')
                ->limit(50)
                ->get()
                ->mapWithKeys(fn (Patient $patient): array => [$patient->id => self::patientLabel($patient)])
                ->all())
            ->getOptionLabelFromRecordUsing(fn (Patient $record): string => self::patientLabel($record))
            ->createOptionForm([
                Grid::make(self::TWO_COLUMNS)->schema(self::components()),
            ])
            ->createOptionModalHeading(__('patients.new_patient'))
            ->default(fn (): ?int => request()->integer('patient') ?: null)
            ->required();
    }

    protected static function patientLabel(Patient $patient): string
    {
        return "{$patient->name} — {$patient->phone}";
    }
}
