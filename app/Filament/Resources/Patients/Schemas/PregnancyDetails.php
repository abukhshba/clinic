<?php

namespace App\Filament\Resources\Patients\Schemas;

use App\Models\Pregnancy;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Illuminate\Database\Eloquent\Model;

/**
 * A pregnancy's main information followed by its own follow-ups. Used for the current pregnancy on the
 * patient profile and for any earlier pregnancy opened from the pregnancies tab.
 */
class PregnancyDetails
{
    /**
     * @param  string  $prefix  State path of the pregnancy ("" when the schema record is the pregnancy itself).
     * @return array<Component>
     */
    public static function components(string $prefix = ''): array
    {
        return [
            Grid::make(['default' => 2, 'lg' => 4])
                ->schema([
                    TextEntry::make("{$prefix}last_menstrual_period")
                        ->label(__('pregnancies.fields.last_menstrual_period'))
                        ->date()
                        ->placeholder(__('pregnancies.unknown')),
                    TextEntry::make("{$prefix}pregnancy_start_date")
                        ->label(__('pregnancies.fields.pregnancy_start_date'))
                        ->date()
                        ->placeholder(__('pregnancies.unknown')),
                    TextEntry::make("{$prefix}expected_delivery_date")
                        ->label(__('pregnancies.fields.expected_delivery_date'))
                        ->date()
                        ->weight('bold'),
                    TextEntry::make("{$prefix}status")
                        ->label(__('pregnancies.fields.status'))
                        ->badge()
                        ->helperText(fn (?Model $record): ?string => self::pregnancy($record, $prefix)?->gestationalAgeLabel()),
                ]),
            TextEntry::make("{$prefix}notes")
                ->label(__('pregnancies.fields.notes'))
                ->placeholder('-'),
            RepeatableEntry::make("{$prefix}followups")
                ->label(__('pregnancies.followups'))
                ->placeholder(__('pregnancies.no_followups'))
                ->table([
                    TableColumn::make(__('pregnancies.followup_fields.followup_date')),
                    TableColumn::make(__('pregnancies.followup_fields.blood_pressure')),
                    TableColumn::make(__('pregnancies.followup_fields.weight')),
                    TableColumn::make(__('pregnancies.followup_fields.symptoms')),
                    TableColumn::make(__('pregnancies.followup_fields.notes')),
                ])
                ->schema([
                    TextEntry::make('followup_date')->date(),
                    TextEntry::make('blood_pressure')->placeholder('-'),
                    TextEntry::make('weight')->suffix(' '.__('pregnancies.kg'))->placeholder('-'),
                    TextEntry::make('symptoms')->placeholder('-'),
                    TextEntry::make('notes')->placeholder('-'),
                ]),
        ];
    }

    /**
     * Resolves the pregnancy shown, whether the schema record is the pregnancy or the patient.
     */
    protected static function pregnancy(mixed $record, string $prefix): ?Pregnancy
    {
        if ($record instanceof Pregnancy) {
            return $record;
        }

        $pregnancy = $prefix === '' ? null : data_get($record, rtrim($prefix, '.'));

        return $pregnancy instanceof Pregnancy ? $pregnancy : null;
    }
}
