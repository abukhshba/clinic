<?php

namespace App\Models;

use Database\Factories\PregnancyFollowupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A pregnancy check recorded during a medical visit.
 *
 * @property int $id
 * @property int $pregnancy_id
 * @property int $visit_id
 * @property Carbon $followup_date
 * @property string|null $blood_pressure e.g. "120/80"
 * @property string|null $weight kg
 * @property string|null $symptoms
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['pregnancy_id', 'visit_id', 'followup_date', 'blood_pressure', 'weight', 'symptoms', 'notes'])]
class PregnancyFollowup extends Model
{
    /** @use HasFactory<PregnancyFollowupFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'followup_date' => 'date',
            'weight' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Pregnancy, $this>
     */
    public function pregnancy(): BelongsTo
    {
        return $this->belongsTo(Pregnancy::class);
    }

    /**
     * @return BelongsTo<Visit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }
}
