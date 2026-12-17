<?php

namespace App\Models\Concerns;

use App\Models\DoctorShare;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * An income or expense that can be split between doctors.
 */
trait HasDoctorShares
{
    public static function bootHasDoctorShares(): void
    {
        static::deleting(function (self $entry): void {
            $entry->shares()->delete();
        });
    }

    /**
     * @return MorphMany<DoctorShare, $this>
     */
    public function shares(): MorphMany
    {
        return $this->morphMany(DoctorShare::class, 'shareable');
    }

    public function isSplit(): bool
    {
        return $this->relationLoaded('shares') ? $this->shares->isNotEmpty() : $this->shares()->exists();
    }
}
