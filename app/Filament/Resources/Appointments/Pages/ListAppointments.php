<?php

namespace App\Filament\Resources\Appointments\Pages;

use App\Filament\Resources\Appointments\AppointmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAppointments extends ListRecords
{
    protected static string $resource = AppointmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('appointments.actions.book')),
        ];
    }

    public function getTabs(): array
    {
        return [
            'today' => Tab::make(__('appointments.tabs.today'))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('appointment_date', today())),
            'upcoming' => Tab::make(__('appointments.tabs.upcoming'))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('appointment_date', '>=', today())),
            'past' => Tab::make(__('appointments.tabs.past'))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('appointment_date', '<', today())),
            'all' => Tab::make(__('appointments.tabs.all')),
        ];
    }
}
