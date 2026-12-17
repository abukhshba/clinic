<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A recurring weekly shift. A doctor may have several shifts on the same day.
 *
 * @property int $id
 * @property int $doctor_id
 * @property int $day_of_week 0 = Sunday ... 6 = Saturday
 * @property string $start_time
 * @property string $end_time
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['doctor_id', 'day_of_week', 'start_time', 'end_time'])]
class DoctorSchedule extends Model
{
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
        ];
    }

    /**
     * Week days keyed by Carbon day number (0 = Sunday), starting on Saturday, named in the current locale.
     *
     * @return array<int, string>
     */
    public static function dayOptions(): array
    {
        $saturday = Carbon::now()->startOfWeek(CarbonInterface::SATURDAY);

        return collect(range(0, 6))
            ->map(fn (int $offset): Carbon => $saturday->copy()->addDays($offset))
            ->mapWithKeys(fn (Carbon $day): array => [$day->dayOfWeek => $day->dayName])
            ->all();
    }

    public static function dayName(int $dayOfWeek): string
    {
        return self::dayOptions()[$dayOfWeek];
    }

    public function timeRangeLabel(): string
    {
        return Appointment::formatTimeRange($this->start_time, $this->end_time);
    }

    /**
     * @return BelongsTo<Doctor, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
