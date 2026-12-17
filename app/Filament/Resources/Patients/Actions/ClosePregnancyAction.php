<?php

namespace App\Filament\Resources\Patients\Actions;

use App\Enums\PregnancyStatus;
use App\Filament\Resources\QueueEntries\Actions\Concerns\ReportsWorkflowErrors;
use App\Models\Pregnancy;
use App\Services\PregnancyService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;

/**
 * Ends an ongoing pregnancy (delivered, or cancelled e.g. miscarriage). The record and its follow-ups are kept.
 */
class ClosePregnancyAction extends Action
{
    use ReportsWorkflowErrors;

    public static function getDefaultName(): ?string
    {
        return 'closePregnancy';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('pregnancies.actions.close'))
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('gray')
            ->visible(fn (Pregnancy $record): bool => $record->isOngoing() && (auth()->user()?->can('update', $record) ?? false))
            ->fillForm(fn (Pregnancy $record): array => ['notes' => $record->notes])
            ->schema([
                Select::make('status')
                    ->label(__('pregnancies.fields.status'))
                    ->options([
                        PregnancyStatus::Completed->value => PregnancyStatus::Completed->getLabel(),
                        PregnancyStatus::Cancelled->value => PregnancyStatus::Cancelled->getLabel(),
                    ])
                    ->required(),
                Textarea::make('notes')
                    ->label(__('pregnancies.fields.notes'))
                    ->rows(3),
            ])
            ->action(fn (Pregnancy $record, array $data) => $this->runWorkflowStep(fn () => app(PregnancyService::class)->close(
                $record,
                PregnancyStatus::from($data['status']),
                $data['notes'] ?? null,
            )))
            ->successNotificationTitle(__('pregnancies.notifications.closed'));
    }
}
