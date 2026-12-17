<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Expense;
use App\Models\Income;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Saves manual incomes and expenses, optionally split between doctors.
 * When split, the doctors' amounts must add up exactly to the total.
 */
class FinanceEntryService
{
    /**
     * @param  array<string, mixed>  $data  description, amount, category, expense_date, payment_method, notes, is_split, shares[doctor_id, amount]
     *
     * @throws ValidationException
     */
    public function saveExpense(?Expense $expense, array $data, ?User $user = null): Expense
    {
        $expense ??= new Expense(['created_by' => $user?->id]);

        return $this->save($expense, 'expense_date', $data);
    }

    /**
     * @param  array<string, mixed>  $data  description, amount, category, income_date, payment_method, notes, is_split, shares[doctor_id, amount]
     *
     * @throws ValidationException
     */
    public function saveIncome(?Income $income, array $data, ?User $user = null): Income
    {
        $income ??= new Income(['created_by' => $user?->id]);

        return $this->save($income, 'income_date', $data);
    }

    /**
     * @template TEntry of Expense|Income
     *
     * @param  TEntry  $entry
     * @param  array<string, mixed>  $data
     * @return TEntry
     *
     * @throws ValidationException
     */
    private function save(Expense|Income $entry, string $dateField, array $data): Expense|Income
    {
        $validated = Validator::make($data, [
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'category' => ['nullable', 'string', 'max:100'],
            $dateField => ['required', 'date'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'notes' => ['nullable', 'string'],
            'is_split' => ['boolean'],
            'shares' => ['exclude_unless:is_split,true', 'required', 'array', 'min:1'],
            'shares.*.doctor_id' => ['required', 'integer', 'distinct', Rule::exists('doctors', 'id')],
            'shares.*.amount' => ['required', 'numeric', 'gt:0'],
        ], [
            'shares.required' => __('finance.errors.split_needs_doctors'),
            'shares.*.doctor_id.distinct' => __('finance.errors.split_duplicate_doctor'),
        ])->validate();

        /** @var array<int, array{doctor_id: int|string, amount: int|float|string}> $shares */
        $shares = ($validated['is_split'] ?? false) ? array_values($validated['shares']) : [];

        $this->ensureSharesMatchTotal($shares, $validated['amount']);

        return DB::transaction(function () use ($entry, $dateField, $validated, $shares): Expense|Income {
            $entry->fill([
                'description' => $validated['description'],
                'amount' => $validated['amount'],
                'category' => $validated['category'] ?? null,
                $dateField => $validated[$dateField],
                'payment_method' => $validated['payment_method'],
                'notes' => $validated['notes'] ?? null,
            ])->save();

            $entry->shares()->delete();

            foreach ($shares as $share) {
                $entry->shares()->create(['doctor_id' => (int) $share['doctor_id'], 'amount' => $share['amount']]);
            }

            return $entry->load('shares');
        });
    }

    /**
     * Compared in piastres (cents) to avoid floating point surprises.
     *
     * @param  array<int, array{doctor_id: int|string, amount: int|float|string}>  $shares
     *
     * @throws ValidationException
     */
    private function ensureSharesMatchTotal(array $shares, int|float|string $total): void
    {
        if ($shares === []) {
            return;
        }

        $totalCents = (int) round((float) $total * 100);
        $sharedCents = array_sum(array_map(fn (array $share): int => (int) round((float) $share['amount'] * 100), $shares));

        if ($sharedCents !== $totalCents) {
            throw ValidationException::withMessages(['shares' => __('finance.errors.split_mismatch', [
                'shared' => number_format($sharedCents / 100, 2),
                'total' => number_format($totalCents / 100, 2),
            ])]);
        }
    }
}
