<?php

namespace App\Filament\Resources\Doctors\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class DoctorsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('doctors.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('specialty')
                    ->label(__('doctors.fields.specialty'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label(__('doctors.fields.phone'))
                    ->placeholder('-'),
                TextColumn::make('services_count')
                    ->label(__('doctors.fields.services'))
                    ->counts('services'),
                IconColumn::make('handles_pregnancies')
                    ->label(__('doctors.fields.handles_pregnancies'))
                    ->boolean()
                    ->toggleable(),
                ToggleColumn::make('is_active')
                    ->label(__('doctors.fields.is_active'))
                    // Inline edits are not covered by resource authorization: only admins may toggle.
                    ->authorize('update'),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('doctors.fields.is_active')),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
