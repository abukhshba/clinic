<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Locale;
use App\Enums\UserRole;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('users.fields.name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label(__('users.fields.email'))
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->label(__('users.fields.password'))
                    ->password()
                    ->revealable()
                    ->minLength(8)
                    ->required(fn (string $operation): bool => $operation === 'create')
                    // Left empty on edit: keep the current password. Hashed by the model cast.
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? __('users.password_helper') : null),
                Select::make('locale')
                    ->label(__('users.fields.locale'))
                    ->options(Locale::class)
                    ->default(Locale::Arabic)
                    ->required(),
                Select::make('role')
                    ->label(__('users.fields.role'))
                    ->options(UserRole::class)
                    ->required()
                    ->live()
                    // Admins cannot change their own role, so the clinic is never left without an admin by accident.
                    ->disabled(fn (?User $record): bool => $record !== null && $record->is(Auth::user()))
                    ->dehydrated(fn (?User $record): bool => $record === null || $record->isNot(Auth::user())),
                Select::make('doctor_id')
                    ->label(__('users.fields.doctor'))
                    ->relationship('doctor', 'name')
                    ->preload()
                    ->unique(ignoreRecord: true)
                    ->helperText(__('users.doctor_helper'))
                    ->visible(fn (Get $get): bool => self::isDoctorRole($get('role')))
                    // Only doctor accounts keep a doctor link.
                    ->dehydrateStateUsing(fn (?int $state, Get $get): ?int => self::isDoctorRole($get('role')) ? $state : null)
                    ->dehydratedWhenHidden(),
            ])
            ->columns(2);
    }

    protected static function isDoctorRole(mixed $role): bool
    {
        return ($role instanceof UserRole ? $role : UserRole::tryFrom((string) $role)) === UserRole::Doctor;
    }
}
