<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\HasDoctorShares;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A clinic expense (rent, supplies, utilities...). Clinic-wide unless split between doctors.
 *
 * @property int $id
 * @property string $description
 * @property string $amount
 * @property string|null $category
 * @property Carbon $expense_date
 * @property PaymentMethod $payment_method
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['description', 'amount', 'category', 'expense_date', 'payment_method', 'notes', 'created_by'])]
class Expense extends Model
{
    use HasDoctorShares;

    /** @use HasFactory<ExpenseFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date',
            'payment_method' => PaymentMethod::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
