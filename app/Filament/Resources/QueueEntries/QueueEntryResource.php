<?php

namespace App\Filament\Resources\QueueEntries;

use App\Enums\QueueStatus;
use App\Filament\Resources\QueueEntries\Pages\ListQueueEntries;
use App\Filament\Resources\QueueEntries\Tables\QueueEntriesTable;
use App\Models\QueueEntry;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The front desk's view of every doctor's waiting queue. Doctors use their dashboard instead.
 */
class QueueEntryResource extends Resource
{
    protected static ?string $model = QueueEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?int $navigationSort = 0;

    public static function getModelLabel(): string
    {
        return __('queue.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('queue.plural');
    }

    /**
     * @return Builder<QueueEntry>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var User $user */
        $user = auth()->user();

        return parent::getEloquentQuery()->scopes(['visibleTo' => [$user]]);
    }

    /**
     * Number of patients waiting right now, across all doctors.
     */
    public static function getNavigationBadge(): ?string
    {
        $waiting = static::getEloquentQuery()
            ->whereDate('queue_date', today())
            ->where('status', QueueStatus::Waiting)
            ->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function table(Table $table): Table
    {
        return QueueEntriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQueueEntries::route('/'),
        ];
    }
}
