<?php

namespace App\Filament\Resources\Patients\Tables;

use App\Enums\Gender;
use App\Models\Patient;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PatientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('patients.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('phone')
                    ->label(__('patients.fields.phone'))
                    // Prefix match so the phone index can be used.
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $phone = Patient::normalizePhone($search);

                        // A name-only search term must not match every phone.
                        return $phone === '' || $phone === '+'
                            ? $query->whereRaw('1 = 0')
                            : $query->where('phone', 'like', $phone.'%');
                    })
                    ->copyable(),
                TextColumn::make('gender')
                    ->label(__('patients.fields.gender'))
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('date_of_birth')
                    ->label(__('patients.fields.age'))
                    ->formatStateUsing(fn (Patient $record): string => $record->ageLabel() ?? '-')
                    ->placeholder('-'),
                TextColumn::make('appointments_count')
                    ->label(__('patients.fields.appointments_count'))
                    ->counts('appointments')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('patients.fields.created_at'))
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->searchPlaceholder(__('patients.search_placeholder'))
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('gender')
                    ->label(__('patients.fields.gender'))
                    ->options(Gender::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
