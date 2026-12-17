<?php

namespace App\Filament\Resources\Patients\RelationManagers;

use App\Filament\Resources\Patients\Actions\ClosePregnancyAction;
use App\Filament\Resources\Patients\Actions\StartPregnancyAction;
use App\Filament\Resources\Patients\Schemas\PregnancyDetails;
use App\Filament\Resources\Patients\Schemas\PregnancyForm;
use App\Filament\Resources\QueueEntries\Actions\Concerns\HaltsWithNotification;
use App\Models\Patient;
use App\Models\Pregnancy;
use App\Models\User;
use App\Services\PregnancyService;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Every pregnancy of the patient, newest first. Opening one shows its details and its own follow-ups.
 */
class PregnanciesRelationManager extends RelationManager
{
    use HaltsWithNotification;

    protected static string $relationship = 'pregnancies';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('pregnancies.plural');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $ownerRecord instanceof Patient
            && $user instanceof User
            && $ownerRecord->canHavePregnancies()
            && $user->can('viewAny', Pregnancy::class)
            && $user->can('viewMedicalRecord', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components(PregnancyForm::components())->columns(3);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components(PregnancyDetails::components())->columns(1);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('pregnancies.model'))
            ->pluralModelLabel(__('pregnancies.plural'))
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('followups')->with('doctor'))
            ->columns([
                TextColumn::make('status')
                    ->label(__('pregnancies.fields.status'))
                    ->badge()
                    ->description(fn (Pregnancy $record): ?string => $record->gestationalAgeLabel()),
                TextColumn::make('last_menstrual_period')
                    ->label(__('pregnancies.fields.last_menstrual_period'))
                    ->date()
                    ->placeholder(__('pregnancies.unknown')),
                TextColumn::make('expected_delivery_date')
                    ->label(__('pregnancies.fields.expected_delivery_date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('followups_count')
                    ->label(__('pregnancies.followups')),
                TextColumn::make('doctor.name')
                    ->label(__('pregnancies.fields.doctor'))
                    ->placeholder('-'),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                StartPregnancyAction::make()
                    ->record(fn (): Model => $this->getOwnerRecord()),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label(__('pregnancies.actions.view_followups'))
                    ->modalWidth('5xl'),
                EditAction::make()
                    ->using(function (Pregnancy $record, array $data): Pregnancy {
                        try {
                            return app(PregnancyService::class)->update($record, $data);
                        } catch (ValidationException $exception) {
                            $this->reportAndHalt($exception);
                        }
                    }),
                ClosePregnancyAction::make(),
            ]);
    }
}
