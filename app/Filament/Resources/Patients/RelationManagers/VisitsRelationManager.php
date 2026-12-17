<?php

namespace App\Filament\Resources\Patients\RelationManagers;

use App\Enums\VisitType;
use App\Filament\Resources\QueueEntries\Tables\QueueEntriesTable;
use App\Models\User;
use App\Models\Visit;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The patient's medical history. Only admins and doctors see it (VisitPolicy); a doctor only their own visits.
 * Visits are created by the consultation workflow, never here.
 */
class VisitsRelationManager extends RelationManager
{
    protected static string $relationship = 'visits';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('visits.history');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('viewAny', Visit::class) ?? false;
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('visit_type')
                    ->label(__('visits.fields.visit_type'))
                    ->options(VisitType::class),
                Textarea::make('notes')
                    ->label(__('visits.fields.notes'))
                    ->rows(8)
                    ->columnSpanFull(),
            ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('started_at')
                    ->label(__('visits.fields.date'))
                    ->dateTime('l j F Y — g:i A'),
                TextEntry::make('doctor.name')
                    ->label(__('visits.fields.doctor')),
                TextEntry::make('visit_type')
                    ->label(__('visits.fields.visit_type'))
                    ->placeholder('-'),
                TextEntry::make('queueEntry.service.name')
                    ->label(__('queue.fields.service')),
                TextEntry::make('durations')
                    ->label(__('visits.fields.durations'))
                    ->state(fn (Visit $record): ?string => QueueEntriesTable::durationsSummary($record->queueEntry))
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('notes')
                    ->label(__('visits.fields.notes'))
                    ->placeholder('-')
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public function table(Table $table): Table
    {
        /** @var User $user */
        $user = auth()->user();

        return $table
            ->modelLabel(__('visits.model'))
            ->pluralModelLabel(__('visits.plural'))
            ->modifyQueryUsing(fn (Builder $query) => $query->scopes(['visibleTo' => [$user]])->with(['doctor', 'queueEntry.service']))
            ->columns([
                TextColumn::make('started_at')
                    ->label(__('visits.fields.date'))
                    ->dateTime('j M Y — g:i A')
                    ->sortable(),
                TextColumn::make('doctor.name')
                    ->label(__('visits.fields.doctor')),
                TextColumn::make('queueEntry.service.name')
                    ->label(__('queue.fields.service')),
                TextColumn::make('visit_type')
                    ->label(__('visits.fields.visit_type'))
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label(__('visits.fields.status'))
                    ->badge(),
                TextColumn::make('notes')
                    ->label(__('visits.fields.notes'))
                    ->limit(60)
                    ->placeholder('-'),
            ])
            ->defaultSort('started_at', 'desc')
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
