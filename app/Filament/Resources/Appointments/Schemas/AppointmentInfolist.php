<?php

namespace App\Filament\Resources\Appointments\Schemas;

use App\Models\Appointment;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AppointmentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('patient.name')
                    ->label(__('appointments.fields.patient')),
                TextEntry::make('patient.phone')
                    ->label(__('patients.fields.phone')),
                TextEntry::make('doctor.name')
                    ->label(__('appointments.fields.doctor')),
                TextEntry::make('status')
                    ->label(__('appointments.fields.status'))
                    ->badge(),
                TextEntry::make('appointment_date')
                    ->label(__('appointments.fields.date'))
                    ->date('l j F Y'),
                TextEntry::make('start_time')
                    ->label(__('appointments.fields.time'))
                    ->formatStateUsing(fn (Appointment $record): string => $record->timeRangeLabel()),
                TextEntry::make('notes')
                    ->label(__('appointments.fields.notes'))
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('creator.name')
                    ->label(__('appointments.fields.created_by'))
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->label(__('appointments.fields.created_at'))
                    ->dateTime(),
            ]);
    }
}
