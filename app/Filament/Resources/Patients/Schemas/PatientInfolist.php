<?php

namespace App\Filament\Resources\Patients\Schemas;

use App\Models\Patient;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * The "profile" tab of the patient page. Medical sections are only shown to admins and the patient's doctors.
 */
class PatientInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('patients.sections.basic'))
                    ->columns(['default' => 1, 'md' => 2, 'xl' => 4])
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('patients.fields.name'))
                            ->weight('bold'),
                        TextEntry::make('phone')
                            ->label(__('patients.fields.phone'))
                            ->copyable(),
                        TextEntry::make('gender')
                            ->label(__('patients.fields.gender'))
                            ->badge()
                            ->placeholder('-'),
                        TextEntry::make('date_of_birth')
                            ->label(__('patients.fields.date_of_birth'))
                            ->date()
                            ->placeholder('-')
                            ->helperText(fn (Patient $record): ?string => $record->ageLabel()),
                        TextEntry::make('address')
                            ->label(__('patients.fields.address'))
                            ->placeholder('-')
                            ->columnSpan(2),
                        TextEntry::make('notes')
                            ->label(__('patients.fields.notes'))
                            ->placeholder('-')
                            ->columnSpan(2),
                    ]),
                Section::make(__('patients.fields.medical_history'))
                    ->icon('heroicon-o-heart')
                    ->columnSpanFull()
                    ->visible(fn (Patient $record): bool => auth()->user()?->can('viewMedicalRecord', $record) ?? false)
                    ->schema([
                        TextEntry::make('medical_history')
                            ->hiddenLabel()
                            ->placeholder(__('patients.no_medical_history'))
                            // Shown exactly as the doctor wrote it, line breaks included.
                            ->extraAttributes(['style' => 'white-space: pre-line']),
                    ]),
                Section::make(__('pregnancies.current'))
                    ->icon('heroicon-o-sparkles')
                    ->columnSpanFull()
                    ->visible(fn (Patient $record): bool => $record->ongoingPregnancy !== null
                        && (auth()->user()?->can('view', $record->ongoingPregnancy) ?? false))
                    ->schema(PregnancyDetails::components('ongoingPregnancy.')),
            ]);
    }
}
