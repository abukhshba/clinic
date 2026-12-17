<?php

namespace App\Filament\Resources\Services\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ServiceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('doctor.name')
                    ->label(__('services.fields.doctor')),
                TextEntry::make('name')
                    ->label(__('services.fields.name')),
                TextEntry::make('description')
                    ->label(__('services.fields.description'))
                    ->placeholder('-')
                    ->columnSpanFull(),
                IconEntry::make('is_active')
                    ->label(__('services.fields.is_active'))
                    ->boolean(),
            ]);
    }
}
