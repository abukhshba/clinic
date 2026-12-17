<?php

namespace App\Filament\Resources\QueueEntries\Pages;

use App\Enums\QueueStatus;
use App\Filament\Resources\QueueEntries\Actions\WalkInCheckInAction;
use App\Filament\Resources\QueueEntries\QueueEntryResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListQueueEntries extends ListRecords
{
    protected static string $resource = QueueEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            WalkInCheckInAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'now' => Tab::make(__('queue.tabs.now'))
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->whereDate('queue_date', today())
                    ->whereIn('status', [QueueStatus::Waiting, QueueStatus::InConsultation])),
            'today' => Tab::make(__('queue.tabs.today'))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('queue_date', today())),
            'all' => Tab::make(__('queue.tabs.all')),
        ];
    }
}
