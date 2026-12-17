<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('users.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('email')
                    ->label(__('users.fields.email'))
                    ->searchable(),
                TextColumn::make('role')
                    ->label(__('users.fields.role'))
                    ->badge()
                    ->placeholder(__('users.no_role')),
                TextColumn::make('doctor.name')
                    ->label(__('users.fields.doctor'))
                    ->placeholder('-'),
                TextColumn::make('locale')
                    ->label(__('users.fields.locale')),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('doctor'))
            ->filters([
                SelectFilter::make('role')
                    ->label(__('users.fields.role'))
                    ->options(UserRole::class),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
