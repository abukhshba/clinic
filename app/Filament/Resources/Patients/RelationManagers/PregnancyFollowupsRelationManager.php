<?php

namespace App\Filament\Resources\Patients\RelationManagers;

use App\Filament\Resources\Patients\Schemas\PregnancyForm;
use App\Filament\Resources\QueueEntries\Actions\Concerns\HaltsWithNotification;
use App\Models\Patient;
use App\Models\Pregnancy;
use App\Models\PregnancyFollowup;
use App\Services\PregnancyService;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * All pregnancy follow-ups of the patient, grouped by pregnancy (newest pregnancy first).
 * Follow-ups are added during a visit (AddPregnancyFollowupAction), not here.
 */
class PregnancyFollowupsRelationManager extends RelationManager
{
    use HaltsWithNotification;

    protected static string $relationship = 'pregnancyFollowups';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('pregnancies.followups');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return PregnanciesRelationManager::canViewForRecord($ownerRecord, $pageClass);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components(PregnancyForm::followupComponents())->columns(3);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('pregnancies.followup'))
            ->pluralModelLabel(__('pregnancies.followups'))
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['pregnancy', 'visit.doctor']))
            ->defaultGroup(
                Group::make('pregnancy_id')
                    ->label(__('pregnancies.model'))
                    ->getTitleFromRecordUsing(fn (PregnancyFollowup $record): string => self::pregnancyTitle($record->pregnancy))
                    ->getDescriptionFromRecordUsing(fn (PregnancyFollowup $record): ?string => $record->pregnancy->gestationalAgeLabel())
                    ->orderQueryUsing(fn (Builder $query, string $direction) => $query->orderBy('pregnancy_id', 'desc'))
                    ->collapsible(),
            )
            ->groupingSettingsHidden()
            ->columns([
                TextColumn::make('followup_date')
                    ->label(__('pregnancies.followup_fields.followup_date'))
                    ->date(),
                TextColumn::make('blood_pressure')
                    ->label(__('pregnancies.followup_fields.blood_pressure'))
                    ->placeholder('-'),
                TextColumn::make('weight')
                    ->label(__('pregnancies.followup_fields.weight'))
                    ->suffix(' '.__('pregnancies.kg'))
                    ->placeholder('-'),
                TextColumn::make('symptoms')
                    ->label(__('pregnancies.followup_fields.symptoms'))
                    ->limit(50)
                    ->placeholder('-'),
                TextColumn::make('notes')
                    ->label(__('pregnancies.followup_fields.notes'))
                    ->limit(50)
                    ->placeholder('-'),
                TextColumn::make('visit.doctor.name')
                    ->label(__('pregnancies.fields.doctor')),
            ])
            ->defaultSort('followup_date')
            ->recordActions([
                EditAction::make()
                    ->authorize(fn (PregnancyFollowup $record): bool => auth()->user()?->can('update', $record->pregnancy) ?? false)
                    ->using(function (PregnancyFollowup $record, array $data): PregnancyFollowup {
                        try {
                            return app(PregnancyService::class)->updateFollowup($record, $data);
                        } catch (ValidationException $exception) {
                            $this->reportAndHalt($exception);
                        }
                    }),
            ]);
    }

    protected static function pregnancyTitle(Pregnancy $pregnancy): string
    {
        return __('pregnancies.group_title', [
            'status' => $pregnancy->status->getLabel(),
            'edd' => $pregnancy->expected_delivery_date->translatedFormat('j F Y'),
        ]);
    }
}
