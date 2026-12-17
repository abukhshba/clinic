<?php

namespace App\Filament\Widgets;

use App\Enums\QueueStatus;
use App\Filament\Widgets\Concerns\FollowsSelectedDoctor;
use App\Models\QueueEntry;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Collection;

/**
 * The selected doctor's day at a glance: waiting, with the doctor now, next, seen, and today's total.
 */
class DoctorDayStats extends StatsOverviewWidget
{
    use FollowsSelectedDoctor;

    protected ?string $pollingInterval = '15s';

    protected int|array|null $columns = ['default' => 2, 'md' => 3, 'xl' => 5];

    protected function getHeading(): ?string
    {
        $name = $this->doctorName();

        return $name === null ? __('dashboard.today_heading') : __('dashboard.today_for', ['doctor' => $name]);
    }

    protected function getStats(): array
    {
        /** @var User $user */
        $user = auth()->user();

        /** @var Collection<int, QueueEntry> $entries */
        $entries = QueueEntry::query()
            ->scopes(['visibleTo' => [$user]])
            ->where('doctor_id', $this->doctorId())
            ->whereDate('queue_date', today())
            ->with('patient')
            ->orderBy('checked_in_at')
            ->orderBy('queue_number')
            ->get();

        $waiting = $entries->where('status', QueueStatus::Waiting);
        $current = $entries->firstWhere('status', QueueStatus::InConsultation);
        $next = $waiting->first();
        $cancelled = $entries->where('status', QueueStatus::Cancelled)->count();

        return [
            Stat::make(__('dashboard.waiting'), $waiting->count())
                ->icon('heroicon-o-clock')
                ->color('gray'),
            Stat::make(__('dashboard.next'), $next?->patient->name ?? '—')
                ->description($next === null ? __('dashboard.nobody_waiting') : __('dashboard.waiting_for', [
                    'number' => $next->queue_number,
                    'minutes' => (int) $next->waitingMinutes(),
                ]))
                ->icon('heroicon-o-arrow-right-circle')
                ->color('warning'),
            Stat::make(__('dashboard.with_doctor'), $current?->patient->name ?? '—')
                ->description($current === null ? __('dashboard.doctor_free') : __('dashboard.since', [
                    'number' => $current->queue_number,
                    'minutes' => (int) $current->consultation_started_at?->diffInMinutes(now()),
                ]))
                ->icon('heroicon-o-user')
                ->color('success'),
            Stat::make(__('dashboard.completed'), $entries->where('status', QueueStatus::Completed)->count())
                ->icon('heroicon-o-check-circle')
                ->color('info'),
            Stat::make(__('dashboard.total_today'), $entries->count() - $cancelled)
                ->description($cancelled > 0 ? trans_choice('dashboard.cancelled_count', $cancelled) : null)
                ->descriptionColor('danger')
                ->icon('heroicon-o-users')
                ->color('primary'),
        ];
    }
}
