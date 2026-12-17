<?php

namespace App\Filament\Resources\Doctors\Schemas;

use App\Models\Doctor;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Doctor picker for any form whose model has a `doctor` relationship (appointments, queue entries).
 */
class DoctorSelect
{
    public static function make(): Select
    {
        return Select::make('doctor_id')
            ->label(__('appointments.fields.doctor'))
            ->relationship(
                'doctor',
                'name',
                // Only active doctors, plus the current one when editing an old record.
                modifyQueryUsing: fn (Builder $query, ?Model $record): Builder => $query->where(
                    fn (Builder $query) => $query->where('is_active', true)
                        ->when($record?->getAttribute('doctor_id'), fn (Builder $query, int $doctorId) => $query->orWhere('id', $doctorId)),
                ),
            )
            ->getOptionLabelFromRecordUsing(fn (Doctor $record): string => "{$record->name} ({$record->specialty})")
            // With a single active doctor there is nothing to choose: preselect them.
            ->default(fn (): ?int => Doctor::onlyActiveId())
            ->preload()
            ->required()
            ->live();
    }
}
