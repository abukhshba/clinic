<?php

namespace App\Filament\Resources\Doctors\Schemas;

use App\Models\DoctorSchedule;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DoctorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('doctors.sections.details'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label(__('doctors.fields.name'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('specialty')
                            ->label(__('doctors.fields.specialty'))
                            ->required()
                            ->maxLength(255)
                            ->datalist(__('doctors.specialty_suggestions')),
                        TextInput::make('phone')
                            ->label(__('doctors.fields.phone'))
                            ->tel()
                            ->maxLength(30),
                        Toggle::make('is_active')
                            ->label(__('doctors.fields.is_active'))
                            ->helperText(__('doctors.is_active_helper'))
                            ->default(true)
                            ->inline(false),
                        Toggle::make('handles_pregnancies')
                            ->label(__('doctors.fields.handles_pregnancies'))
                            ->helperText(__('doctors.handles_pregnancies_helper'))
                            ->inline(false),
                    ]),
                Section::make(__('doctors.sections.working_hours'))
                    ->description(__('doctors.working_hours_description'))
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('schedules')
                            ->hiddenLabel()
                            ->relationship()
                            ->columns(3)
                            ->defaultItems(0)
                            ->addActionLabel(__('doctors.add_shift'))
                            ->reorderable(false)
                            ->schema([
                                Select::make('day_of_week')
                                    ->label(__('doctors.fields.day'))
                                    ->options(DoctorSchedule::dayOptions())
                                    ->required(),
                                TimePicker::make('start_time')
                                    ->label(__('doctors.fields.start_time'))
                                    ->seconds(false)
                                    ->required(),
                                TimePicker::make('end_time')
                                    ->label(__('doctors.fields.end_time'))
                                    ->seconds(false)
                                    ->required()
                                    ->after('start_time'),
                            ]),
                    ]),
            ]);
    }
}
