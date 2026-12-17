<?php

namespace App\Filament\Resources\Doctors\Schemas;

use App\Models\DoctorSchedule;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DoctorInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('doctors.sections.details'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('doctors.fields.name')),
                        TextEntry::make('specialty')
                            ->label(__('doctors.fields.specialty')),
                        TextEntry::make('phone')
                            ->label(__('doctors.fields.phone'))
                            ->placeholder('-'),
                        IconEntry::make('is_active')
                            ->label(__('doctors.fields.is_active'))
                            ->boolean(),
                        TextEntry::make('services.name')
                            ->label(__('doctors.fields.services'))
                            ->badge()
                            ->placeholder(__('doctors.no_services'))
                            ->columnSpanFull(),
                    ]),
                Section::make(__('doctors.sections.working_hours'))
                    ->schema([
                        RepeatableEntry::make('schedules')
                            ->hiddenLabel()
                            ->placeholder(__('doctors.no_schedule'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('day_of_week')
                                    ->hiddenLabel()
                                    ->formatStateUsing(fn (int $state): string => DoctorSchedule::dayName($state)),
                                TextEntry::make('start_time')
                                    ->hiddenLabel()
                                    ->formatStateUsing(fn (DoctorSchedule $record): string => $record->timeRangeLabel()),
                            ]),
                    ]),
            ]);
    }
}
