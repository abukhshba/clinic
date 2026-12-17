<?php

namespace App\Filament\Pages;

use App\Enums\QueueStatus;
use App\Filament\Widgets\DoctorDayStats;
use App\Filament\Widgets\TodayAppointments;
use App\Filament\Widgets\TodayQueue;
use App\Models\Doctor;
use App\Models\QueueEntry;
use App\Models\User;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFilters;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;

/**
 * The front desk's control room: one tab per doctor; each tab shows that doctor's day (stats, queue and
 * appointments not arrived yet). A doctor sees only their own day. No money is shown here.
 */
class Dashboard extends BaseDashboard
{
    use HasFilters;

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.pages.dashboard-doctor-tabs')
                ->viewData(fn (): array => [
                    'doctors' => $this->doctorTabs(),
                    'activeDoctorId' => self::selectedDoctorId($this->filters),
                ])
                ->visible(fn (): bool => self::doctorOptions()->count() > 1),
            $this->getWidgetsContentComponent(),
        ]);
    }

    public function getColumns(): int
    {
        return 1;
    }

    public function getWidgets(): array
    {
        return [
            DoctorDayStats::class,
            TodayQueue::class,
            TodayAppointments::class,
        ];
    }

    public function selectDoctor(int $doctorId): void
    {
        if (! self::doctorOptions()->has($doctorId)) {
            return;
        }

        $this->filters = ['doctor' => $doctorId];
        $this->updatedFilters();
    }

    public function getTitle(): string
    {
        return __('dashboard.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('dashboard.title');
    }

    /**
     * Doctors the current user can follow: every active doctor for the front desk, their own doctor for a doctor.
     *
     * @return Collection<int, string> id => name
     */
    public static function doctorOptions(): Collection
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return collect();
        }

        if ($user->isDoctor()) {
            return $user->doctor_id === null
                ? collect()
                : Doctor::query()->whereKey($user->doctor_id)->pluck('name', 'id');
        }

        if ($user->managesFrontDesk()) {
            return Doctor::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id');
        }

        return collect();
    }

    /**
     * The doctor whose tab is open (the first one when none was chosen, or the choice is not allowed).
     *
     * @param  array<string, mixed>|null  $filters
     */
    public static function selectedDoctorId(?array $filters): ?int
    {
        $options = self::doctorOptions();
        $wanted = $filters['doctor'] ?? null;

        if (is_numeric($wanted) && $options->has((int) $wanted)) {
            return (int) $wanted;
        }

        $first = $options->keys()->first();

        return is_int($first) ? $first : null;
    }

    /**
     * @return array<int, array{id: int, name: string, waiting: int, busy: bool}>
     */
    protected function doctorTabs(): array
    {
        $counts = QueueEntry::query()
            ->whereDate('queue_date', today())
            ->whereIn('status', [QueueStatus::Waiting, QueueStatus::InConsultation])
            ->selectRaw('doctor_id, status, count(*) as entries')
            ->groupBy('doctor_id', 'status')
            ->toBase()
            ->get();

        return self::doctorOptions()
            ->map(fn (string $name, int $id): array => [
                'id' => $id,
                'name' => $name,
                'waiting' => (int) $counts->where('doctor_id', $id)->where('status', QueueStatus::Waiting->value)->sum('entries'),
                'busy' => $counts->where('doctor_id', $id)->where('status', QueueStatus::InConsultation->value)->isNotEmpty(),
            ])
            ->values()
            ->all();
    }
}
