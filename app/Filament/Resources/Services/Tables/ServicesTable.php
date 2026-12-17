<?php

namespace App\Filament\Resources\Services\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class ServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('services.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('doctor.name')
                    ->label(__('services.fields.doctor'))
                    ->sortable(),
                TextColumn::make('description')
                    ->label(__('services.fields.description'))
                    ->limit(60)
                    ->placeholder('-'),
                ToggleColumn::make('is_active')
                    ->label(__('services.fields.is_active'))
                    // Inline edits are not covered by resource authorization: only admins may toggle.
                    ->authorize('update'),
            ])
            ->defaultGroup(Group::make('doctor.name')->label(__('services.fields.doctor')))
            ->filters([
                SelectFilter::make('doctor')
                    ->label(__('services.fields.doctor'))
                    ->relationship('doctor', 'name'),
                TernaryFilter::make('is_active')
                    ->label(__('services.fields.is_active')),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
