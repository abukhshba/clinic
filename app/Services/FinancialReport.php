<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\QueueStatus;
use App\Models\Doctor;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Payment;
use App\Models\QueueEntry;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Money in and out for a date range, optionally for one doctor. Cash basis: money is counted when it moves.
 *
 * - Patient income: payments taken at check-in or later, minus refunds (refunds are negative payments).
 * - Other income and expenses: entered manually; a split entry counts for each doctor by their share,
 *   an entry that is not split belongs to the clinic as a whole (not to any doctor).
 *
 * @phpstan-type Line array{date: string, method: string, category: ?string, doctor_id: ?int, amount: float}
 * @phpstan-type Row array<string, string|int|float>
 */
class FinancialReport
{
    public readonly Carbon $from;

    public readonly Carbon $until;

    /** @var Collection<int, Line>|null */
    private ?Collection $otherIncomeLines = null;

    /** @var Collection<int, Line>|null */
    private ?Collection $expenseLines = null;

    public function __construct(CarbonInterface|string $from, CarbonInterface|string $until, public readonly ?int $doctorId = null)
    {
        $this->from = Carbon::parse($from)->startOfDay();
        $this->until = Carbon::parse($until)->endOfDay();
    }

    public static function forDay(CarbonInterface $day, ?int $doctorId = null): self
    {
        return new self($day, $day, $doctorId);
    }

    public static function forMonth(CarbonInterface $day, ?int $doctorId = null): self
    {
        return new self($day->copy()->startOfMonth(), $day->copy()->endOfMonth(), $doctorId);
    }

    /**
     * Patient payments and refunds in the period.
     *
     * @return Builder<Payment>
     */
    public function payments(): Builder
    {
        return Payment::query()
            ->whereBetween('paid_at', [$this->from, $this->until])
            ->when($this->doctorId, fn (Builder $query, int $doctorId) => $query->whereHas(
                'queueEntry',
                fn (Builder $query) => $query->where('doctor_id', $doctorId),
            ));
    }

    /**
     * Collected from patients, net of refunds.
     */
    public function patientIncome(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    /**
     * Given back to patients (a positive number).
     */
    public function refunds(): float
    {
        return abs((float) $this->payments()->where('type', PaymentType::Refund)->sum('amount'));
    }

    public function otherIncome(): float
    {
        return (float) $this->otherIncomeLines()->sum('amount');
    }

    public function revenue(): float
    {
        return $this->patientIncome() + $this->otherIncome();
    }

    public function expenses(): float
    {
        return (float) $this->expenseLines()->sum('amount');
    }

    public function net(): float
    {
        return $this->revenue() - $this->expenses();
    }

    /**
     * Charged but not yet collected, for patients checked in during the period (cancelled entries excluded).
     */
    public function outstanding(): float
    {
        $entries = QueueEntry::query()
            ->whereDate('queue_date', '>=', $this->from->toDateString())
            ->whereDate('queue_date', '<=', $this->until->toDateString())
            ->where('status', '!=', QueueStatus::Cancelled)
            ->when($this->doctorId, fn (Builder $query, int $doctorId) => $query->where('doctor_id', $doctorId))
            ->withSum('payments', 'amount')
            ->get(['id', 'amount']);

        return (float) $entries->sum(fn (QueueEntry $entry): float => max(0.0, (float) $entry->amount - (float) $entry->getAttribute('payments_sum_amount')));
    }

    /**
     * One row per day with movement.
     *
     * @return array<int, Row>
     */
    public function daily(): array
    {
        return $this->byPeriod(10, fn (string $period): string => Carbon::parse($period)->translatedFormat('D j M Y'));
    }

    /**
     * One row per month with movement.
     *
     * @return array<int, Row>
     */
    public function monthly(): array
    {
        return $this->byPeriod(7, fn (string $period): string => Carbon::parse("{$period}-01")->translatedFormat('F Y'));
    }

    /**
     * Per doctor: patient income, their share of other income and of expenses, and net.
     * Entries that are not split appear on a "clinic" row (only when no doctor filter is applied).
     *
     * @return array<int, Row>
     */
    public function byDoctor(): array
    {
        $patientIncome = $this->payments()
            ->join('queue_entries', 'queue_entries.id', '=', 'payments.queue_entry_id')
            ->select('queue_entries.doctor_id', DB::raw('sum(payments.amount) as total'))
            ->groupBy('queue_entries.doctor_id')
            ->toBase()
            ->pluck('total', 'doctor_id');

        $otherIncome = $this->sumByDoctor($this->otherIncomeLines());
        $expenses = $this->sumByDoctor($this->expenseLines());

        $doctorIds = collect($patientIncome->keys())->merge($otherIncome->keys())->merge($expenses->keys())->unique();
        $names = Doctor::query()->whereKey($doctorIds->all())->orderBy('name')->pluck('name', 'id');

        $rows = $names->map(fn (string $name, int $doctorId): array => self::netRow(
            $name,
            (float) ($patientIncome[$doctorId] ?? 0),
            (float) ($otherIncome[$doctorId] ?? 0),
            (float) ($expenses[$doctorId] ?? 0),
        ))->values();

        $clinicIncome = (float) $this->otherIncomeLines()->whereNull('doctor_id')->sum('amount');
        $clinicExpenses = (float) $this->expenseLines()->whereNull('doctor_id')->sum('amount');

        if ($clinicIncome != 0 || $clinicExpenses != 0) {
            $rows->push(self::netRow(__('finance.clinic_not_split'), 0.0, $clinicIncome, $clinicExpenses));
        }

        return $rows->all();
    }

    /**
     * @return array<int, Row>
     */
    public function byService(): array
    {
        return $this->payments()
            ->join('queue_entries', 'queue_entries.id', '=', 'payments.queue_entry_id')
            ->join('services', 'services.id', '=', 'queue_entries.service_id')
            ->join('doctors', 'doctors.id', '=', 'queue_entries.doctor_id')
            ->select(
                DB::raw('services.name as service_name'),
                DB::raw('doctors.name as doctor_name'),
                DB::raw('count(distinct queue_entries.id) as patients'),
                DB::raw('sum(payments.amount) as total'),
            )
            ->groupBy('queue_entries.service_id', 'services.name', 'doctors.name')
            ->orderByDesc('total')
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'label' => "{$row->service_name} — {$row->doctor_name}",
                'count' => (int) $row->patients,
                'total' => (float) $row->total,
            ])
            ->all();
    }

    /**
     * Money in and out per payment method: what should be in the cash drawer and what went through transfers.
     *
     * @return array<int, Row>
     */
    public function byPaymentMethod(): array
    {
        $patientIncome = $this->payments()
            ->select('payment_method', DB::raw('sum(amount) as total'))
            ->groupBy('payment_method')
            ->toBase()
            ->pluck('total', 'payment_method');

        $otherIncome = $this->otherIncomeLines()->groupBy('method')->map(fn (Collection $lines): float => (float) $lines->sum('amount'));
        $expenses = $this->expenseLines()->groupBy('method')->map(fn (Collection $lines): float => (float) $lines->sum('amount'));

        return collect(PaymentMethod::cases())
            ->map(fn (PaymentMethod $method): array => self::netRow(
                $method->getLabel(),
                (float) ($patientIncome[$method->value] ?? 0),
                (float) ($otherIncome[$method->value] ?? 0),
                (float) ($expenses[$method->value] ?? 0),
            ))
            ->filter(fn (array $row): bool => $row['patient_income'] != 0 || $row['other_income'] != 0 || $row['expenses'] != 0)
            ->values()
            ->all();
    }

    /**
     * @return array<int, Row>
     */
    public function expensesByCategory(): array
    {
        return $this->expenseLines()
            ->groupBy(fn (array $line): string => $line['category'] ?? __('expenses.uncategorized'))
            ->map(fn (Collection $lines, string $category): array => [
                'label' => $category,
                'count' => $lines->count(),
                'total' => (float) $lines->sum('amount'),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();
    }

    /**
     * The daily closing: for each doctor, patients checked in, money received by method, refunds and net collected;
     * then the doctor's share of other income and expenses and the final net (admins only on screen).
     *
     * @return array<int, Row>
     */
    public function closingByDoctor(): array
    {
        $movements = $this->payments()
            ->join('queue_entries', 'queue_entries.id', '=', 'payments.queue_entry_id')
            ->select('queue_entries.doctor_id', 'payments.type', 'payments.payment_method', DB::raw('sum(payments.amount) as total'))
            ->groupBy('queue_entries.doctor_id', 'payments.type', 'payments.payment_method')
            ->toBase()
            ->get();

        $patients = QueueEntry::query()
            ->whereDate('queue_date', '>=', $this->from->toDateString())
            ->whereDate('queue_date', '<=', $this->until->toDateString())
            ->where('status', '!=', QueueStatus::Cancelled)
            ->when($this->doctorId, fn (Builder $query, int $doctorId) => $query->where('doctor_id', $doctorId))
            ->select('doctor_id', DB::raw('count(*) as patients'))
            ->groupBy('doctor_id')
            ->toBase()
            ->pluck('patients', 'doctor_id');

        $otherIncome = $this->sumByDoctor($this->otherIncomeLines());
        $expenses = $this->sumByDoctor($this->expenseLines());

        $doctorsWithMovement = collect($movements->pluck('doctor_id'))
            ->merge($patients->keys())
            ->merge($otherIncome->keys())
            ->merge($expenses->keys())
            ->all();

        $doctors = Doctor::query()
            ->when($this->doctorId, fn (Builder $query, int $doctorId) => $query->whereKey($doctorId))
            ->where(fn (Builder $query) => $query->where('is_active', true)->orWhereIn('id', $doctorsWithMovement))
            ->orderBy('name')
            ->pluck('name', 'id');

        return $doctors->map(function (string $name, int $doctorId) use ($movements, $patients, $otherIncome, $expenses): array {
            $mine = $movements->where('doctor_id', $doctorId);
            $received = fn (PaymentMethod $method): float => (float) $mine
                ->where('type', PaymentType::Payment->value)
                ->where('payment_method', $method->value)
                ->sum('total');
            $collected = (float) $mine->sum('total');
            $doctorOtherIncome = (float) ($otherIncome[$doctorId] ?? 0);
            $doctorExpenses = (float) ($expenses[$doctorId] ?? 0);

            return [
                'label' => $name,
                'patients' => (int) ($patients[$doctorId] ?? 0),
                'cash' => $received(PaymentMethod::Cash),
                'transfer' => $received(PaymentMethod::BankTransfer),
                'refunds' => abs((float) $mine->where('type', PaymentType::Refund->value)->sum('total')),
                'collected' => $collected,
                'other_income' => $doctorOtherIncome,
                'expenses' => $doctorExpenses,
                'net' => $collected + $doctorOtherIncome - $doctorExpenses,
            ];
        })->values()->all();
    }

    /**
     * @param  callable(string): string  $formatPeriod
     * @return array<int, Row>
     */
    private function byPeriod(int $length, callable $formatPeriod): array
    {
        $patientIncome = $this->payments()
            ->get(['paid_at', 'amount'])
            ->groupBy(fn (Payment $payment): string => substr($payment->paid_at->format('Y-m-d'), 0, $length))
            ->map(fn (EloquentCollection $payments): float => (float) $payments->sum('amount'));

        $periodOf = fn (array $line): string => substr($line['date'], 0, $length);
        $otherIncome = $this->otherIncomeLines()->groupBy($periodOf)->map(fn (Collection $lines): float => (float) $lines->sum('amount'));
        $expenses = $this->expenseLines()->groupBy($periodOf)->map(fn (Collection $lines): float => (float) $lines->sum('amount'));

        return collect($patientIncome->keys())->merge($otherIncome->keys())->merge($expenses->keys())
            ->unique()
            ->sort()
            ->map(fn (string $period): array => self::netRow(
                $formatPeriod($period),
                (float) ($patientIncome[$period] ?? 0),
                (float) ($otherIncome[$period] ?? 0),
                (float) ($expenses[$period] ?? 0),
            ))
            ->values()
            ->all();
    }

    /**
     * @return Row
     */
    private static function netRow(string $label, float $patientIncome, float $otherIncome, float $expenses): array
    {
        return [
            'label' => $label,
            'patient_income' => $patientIncome,
            'other_income' => $otherIncome,
            'expenses' => $expenses,
            'net' => $patientIncome + $otherIncome - $expenses,
        ];
    }

    /**
     * @param  Collection<int, Line>  $lines
     * @return Collection<int, float>
     */
    private function sumByDoctor(Collection $lines): Collection
    {
        return $lines->whereNotNull('doctor_id')
            ->groupBy('doctor_id')
            ->map(fn (Collection $doctorLines): float => (float) $doctorLines->sum('amount'));
    }

    /**
     * @return Collection<int, Line>
     */
    private function otherIncomeLines(): Collection
    {
        return $this->otherIncomeLines ??= $this->lines(
            Income::query()
                ->whereDate('income_date', '>=', $this->from->toDateString())
                ->whereDate('income_date', '<=', $this->until->toDateString())
                ->with('shares')
                ->get()
                ->map(fn (Income $income): array => [$income->income_date->toDateString(), $income]),
        );
    }

    /**
     * @return Collection<int, Line>
     */
    private function expenseLines(): Collection
    {
        return $this->expenseLines ??= $this->lines(
            Expense::query()
                ->whereDate('expense_date', '>=', $this->from->toDateString())
                ->whereDate('expense_date', '<=', $this->until->toDateString())
                ->with('shares')
                ->get()
                ->map(fn (Expense $expense): array => [$expense->expense_date->toDateString(), $expense]),
        );
    }

    /**
     * One line per doctor share, or one clinic line (doctor_id null) for an entry that is not split.
     * With a doctor filter, only that doctor's shares are kept.
     *
     * @param  iterable<int, array{0: string, 1: Expense|Income}>  $entries  [date, entry]
     * @return Collection<int, Line>
     */
    private function lines(iterable $entries): Collection
    {
        $lines = collect();

        foreach ($entries as [$date, $entry]) {
            $base = ['date' => $date, 'method' => $entry->payment_method->value, 'category' => $entry->category];

            if ($entry->shares->isEmpty()) {
                $lines->push([...$base, 'doctor_id' => null, 'amount' => (float) $entry->amount]);

                continue;
            }

            foreach ($entry->shares as $share) {
                $lines->push([...$base, 'doctor_id' => $share->doctor_id, 'amount' => (float) $share->amount]);
            }
        }

        return $this->doctorId === null ? $lines : $lines->where('doctor_id', $this->doctorId)->values();
    }
}
