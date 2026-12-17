<?php

namespace App\Models;

use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $doctor_id
 * @property string $name
 * @property string|null $description
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['doctor_id', 'name', 'description', 'is_active'])]
class Service extends Model
{
    /**
     * The service selected by default at check-in (an ordinary consultation).
     */
    public const DEFAULT_NAME = 'كشف';

    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Doctor, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * The doctor's default service ("كشف"), or their first active service when they have none by that name.
     */
    public static function defaultIdFor(?int $doctorId): ?int
    {
        if ($doctorId === null) {
            return null;
        }

        $id = static::query()
            ->where('doctor_id', $doctorId)
            ->where('is_active', true)
            ->orderByRaw('case when name = ? then 0 else 1 end', [self::DEFAULT_NAME])
            ->orderBy('id')
            ->value('id');

        return is_int($id) ? $id : null;
    }

    /**
     * Money collected for this service (revenue by service).
     *
     * @return HasManyThrough<Payment, QueueEntry, $this>
     */
    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, QueueEntry::class);
    }
}
