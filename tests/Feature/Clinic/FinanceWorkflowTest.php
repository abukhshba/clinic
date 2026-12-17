<?php

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\QueueStatus;
use App\Filament\Pages\DailyClosing;
use App\Filament\Pages\FinancialReports;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\Expenses\Pages\ManageExpenses;
use App\Filament\Resources\Incomes\IncomeResource;
use App\Filament\Resources\Incomes\Pages\ManageIncomes;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\QueueEntries\Pages\ListQueueEntries;
use App\Filament\Widgets\Finance\DailyClosingTable;
use App\Filament\Widgets\Finance\RevenueByDoctor;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Payment;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\User;
use App\Services\FinanceEntryService;
use App\Services\FinancialReport;
use App\Services\QueueService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    app()->setLocale('en');
    $this->travelTo(Carbon::parse('2026-03-15 18:00'));

    $this->doctor = Doctor::factory()->workingEveryDay()->create();
    $this->service = Service::factory()->for($this->doctor)->create();
    $this->receptionist = User::factory()->create(['locale' => 'en']);
    $this->admin = User::factory()->admin()->create(['locale' => 'en']);

    /** A payment for a patient of the given doctor (charged the same amount), collected at the given time. */
    $this->payment = function (string $amount, PaymentMethod $method, string $paidAt, ?Doctor $doctor = null): Payment {
        $doctor ??= $this->doctor;
        $entry = QueueEntry::factory()->for($doctor)->create([
            'amount' => $amount,
            'queue_date' => Carbon::parse($paidAt)->toDateString(),
        ]);

        return Payment::factory()->for($entry)->create(['amount' => $amount, 'payment_method' => $method, 'paid_at' => $paidAt]);
    };
});

describe('collecting payments', function () {
    beforeEach(function () {
        $this->entry = QueueEntry::factory()->for($this->doctor)->create(['service_id' => $this->service->id, 'amount' => '300.00']);
    });

    it('lets reception collect what is due in parts, by different methods', function () {
        $this->actingAs($this->receptionist);

        Livewire::test(ListQueueEntries::class)
            ->callAction(TestAction::make('collectPayment')->table($this->entry), [
                'amount' => '100',
                'payment_method' => PaymentMethod::Cash->value,
            ])
            ->assertHasNoFormErrors()
            ->callAction(TestAction::make('collectPayment')->table($this->entry), [
                'amount' => '200',
                'payment_method' => PaymentMethod::BankTransfer->value,
            ])
            ->assertHasNoFormErrors()
            ->assertActionHidden(TestAction::make('collectPayment')->table($this->entry));

        expect($this->entry->payments()->get(['amount', 'payment_method', 'received_by'])->toArray())->toBe([
            ['amount' => '100.00', 'payment_method' => 'cash', 'received_by' => $this->receptionist->id],
            ['amount' => '200.00', 'payment_method' => 'bank_transfer', 'received_by' => $this->receptionist->id],
        ])->and($this->entry->fresh()->isFullyPaid())->toBeTrue();
    });

    it('never collects more than what is due', function () {
        app(QueueService::class)->recordPayment($this->entry, ['amount' => '250', 'payment_method' => 'cash']);

        expect(fn () => app(QueueService::class)->recordPayment($this->entry, ['amount' => '60', 'payment_method' => 'cash']))
            ->toThrow(ValidationException::class, 'more than what is due (50.00)')
            ->and($this->entry->paidAmount())->toBe('250.00');
    });

    it('does not collect for a cancelled check-in', function () {
        $this->entry->update(['status' => QueueStatus::Cancelled]);

        app(QueueService::class)->recordPayment($this->entry, ['amount' => '100', 'payment_method' => 'cash']);
    })->throws(ValidationException::class, 'cancelled');

    it('does not lower the amount charged below what was already paid', function () {
        app(QueueService::class)->recordPayment($this->entry, ['amount' => '300', 'payment_method' => 'cash']);

        app(QueueService::class)->updateCheckIn($this->entry, ['service_id' => $this->service->id, 'amount' => '200']);
    })->throws(ValidationException::class, 'already paid (300.00)');

    it('keeps payments read-only, even for admins', function () {
        expect($this->admin->can('update', Payment::factory()->for($this->entry)->create()))->toBeFalse()
            ->and($this->admin->can('delete', Payment::first()))->toBeFalse();
    });
});

describe('cancelling a waiting patient', function () {
    beforeEach(function () {
        $this->appointment = Appointment::factory()->for($this->doctor)->create(['appointment_date' => today()]);
        $this->entry = app(QueueService::class)->checkInAppointment($this->appointment, [
            'service_id' => $this->service->id,
            'amount' => '300',
            'payment_method' => PaymentMethod::Cash->value,
        ], $this->receptionist);
    });

    it('refunds the exact amount paid as money out and cancels the appointment', function () {
        $this->actingAs($this->receptionist);

        Livewire::test(ListQueueEntries::class)
            ->callAction(TestAction::make('cancelQueueEntry')->table($this->entry));

        $refund = $this->entry->payments()->where('type', PaymentType::Refund)->sole();

        expect($this->entry->payments()->count())->toBe(2)
            ->and($refund)
            ->amount->toBe('-300.00')
            ->payment_method->toBe(PaymentMethod::Cash)
            ->received_by->toBe($this->receptionist->id)
            ->and($this->entry->fresh()->status)->toBe(QueueStatus::Cancelled)
            ->and($this->appointment->fresh()->status)->toBe(AppointmentStatus::Cancelled)
            ->and(FinancialReport::forDay(today())->patientIncome())->toBe(0.0)
            ->and(FinancialReport::forDay(today())->refunds())->toBe(300.0);
    });

    it('refunds each payment method separately', function () {
        $entry = QueueEntry::factory()->for($this->doctor)->create(['service_id' => $this->service->id, 'amount' => '300']);
        app(QueueService::class)->recordPayment($entry, ['amount' => '100', 'payment_method' => 'cash']);
        app(QueueService::class)->recordPayment($entry, ['amount' => '50', 'payment_method' => 'bank_transfer']);

        app(QueueService::class)->cancel($entry);

        expect($entry->payments()->where('type', PaymentType::Refund)->orderBy('payment_method')->pluck('amount', 'payment_method')->all())
            ->toBe(['bank_transfer' => '-50.00', 'cash' => '-100.00'])
            ->and($entry->paidAmount())->toBe('0.00');
    });

    it('cannot cancel once the consultation started', function () {
        app(QueueService::class)->startConsultation($this->entry);

        expect(fn () => app(QueueService::class)->cancel($this->entry->fresh()))->toThrow(ValidationException::class)
            ->and($this->entry->payments()->where('type', PaymentType::Refund)->exists())->toBeFalse();
    });
});

describe('expenses and other income', function () {
    beforeEach(function () {
        $this->otherDoctor = Doctor::factory()->create();
        $this->rent = [
            'description' => 'March rent',
            'amount' => '4000',
            'category' => 'Rent',
            'expense_date' => '2026-03-01',
            'payment_method' => PaymentMethod::BankTransfer->value,
        ];
    });

    it('records an expense for the whole clinic', function () {
        $this->actingAs($this->admin);

        Livewire::test(ManageExpenses::class)
            ->callAction('create', [...$this->rent, 'is_split' => false])
            ->assertHasNoFormErrors();

        expect(Expense::sole())
            ->amount->toBe('4000.00')
            ->payment_method->toBe(PaymentMethod::BankTransfer)
            ->created_by->toBe($this->admin->id)
            ->and(Expense::sole()->isSplit())->toBeFalse();
    });

    it('splits an expense between doctors', function () {
        $this->actingAs($this->admin);

        Livewire::test(ManageExpenses::class)
            ->callAction('create', [...$this->rent, 'is_split' => true, 'shares' => [
                ['doctor_id' => $this->doctor->id, 'amount' => '2500'],
                ['doctor_id' => $this->otherDoctor->id, 'amount' => '1500'],
            ]])
            ->assertHasNoFormErrors();

        expect(Expense::sole()->shares()->pluck('amount', 'doctor_id')->all())->toBe([
            $this->doctor->id => '2500.00',
            $this->otherDoctor->id => '1500.00',
        ]);
    });

    it('refuses a split that does not add up to the total', function () {
        $this->actingAs($this->admin);

        Livewire::test(ManageExpenses::class)
            ->callAction('create', [...$this->rent, 'is_split' => true, 'shares' => [
                ['doctor_id' => $this->doctor->id, 'amount' => '2500'],
                ['doctor_id' => $this->otherDoctor->id, 'amount' => '1000'],
            ]])
            ->assertNotified('The doctors\' amounts add up to 3,500.00, but the total is 4,000.00.');

        expect(Expense::count())->toBe(0);
    });

    it('refuses the same doctor twice in a split', function () {
        app(FinanceEntryService::class)->saveExpense(null, [...$this->rent, 'is_split' => true, 'shares' => [
            ['doctor_id' => $this->doctor->id, 'amount' => '2000'],
            ['doctor_id' => $this->doctor->id, 'amount' => '2000'],
        ]]);
    })->throws(ValidationException::class, 'only once');

    it('removes the split when it is turned off', function () {
        $expense = app(FinanceEntryService::class)->saveExpense(null, [...$this->rent, 'is_split' => true, 'shares' => [
            ['doctor_id' => $this->doctor->id, 'amount' => '4000'],
        ]]);
        $this->actingAs($this->admin);

        Livewire::test(ManageExpenses::class)
            ->callAction(TestAction::make('edit')->table($expense), [...$this->rent, 'is_split' => false])
            ->assertHasNoFormErrors();

        expect($expense->shares()->count())->toBe(0);
    });

    it('records other income, split between doctors', function () {
        $this->actingAs($this->admin);

        Livewire::test(ManageIncomes::class)
            ->callAction('create', [
                'description' => 'Ultrasound device rental',
                'amount' => '900',
                'income_date' => '2026-03-10',
                'payment_method' => PaymentMethod::Cash->value,
                'is_split' => true,
                'shares' => [
                    ['doctor_id' => $this->doctor->id, 'amount' => '600'],
                    ['doctor_id' => $this->otherDoctor->id, 'amount' => '300'],
                ],
            ])
            ->assertHasNoFormErrors();

        expect(Income::sole()->shares()->sum('amount'))->toEqual(900);
    });

    it('is closed to receptionists and doctors', function (Closure $user) {
        $this->actingAs($user());

        $this->get(ExpenseResource::getUrl('index'))->assertForbidden();
        $this->get(IncomeResource::getUrl('index'))->assertForbidden();
        $this->get(PaymentResource::getUrl('index'))->assertForbidden();
        $this->get(FinancialReports::getUrl())->assertForbidden();
    })->with([
        'receptionist' => [fn () => test()->receptionist],
        'doctor' => [fn () => User::factory()->doctor(test()->doctor)->create()],
    ]);
});

describe('reports', function () {
    beforeEach(function () {
        $this->otherDoctor = Doctor::factory()->create();

        ($this->payment)('200.00', PaymentMethod::Cash, '2026-03-15 10:00');
        ($this->payment)('150.00', PaymentMethod::BankTransfer, '2026-03-15 11:00', $this->otherDoctor);
        ($this->payment)('300.00', PaymentMethod::BankTransfer, '2026-03-02 12:00');
        ($this->payment)('500.00', PaymentMethod::Cash, '2026-02-20 12:00');

        $entries = app(FinanceEntryService::class);
        $entries->saveExpense(null, ['description' => 'Gloves', 'amount' => '120', 'category' => 'Supplies', 'expense_date' => '2026-03-15', 'payment_method' => 'cash']);
        $entries->saveExpense(null, ['description' => 'Rent', 'amount' => '1000', 'category' => 'Rent', 'expense_date' => '2026-03-01', 'payment_method' => 'bank_transfer', 'is_split' => true, 'shares' => [
            ['doctor_id' => $this->doctor->id, 'amount' => '600'],
            ['doctor_id' => $this->otherDoctor->id, 'amount' => '400'],
        ]]);
        $entries->saveExpense(null, ['description' => 'Old', 'amount' => '999', 'expense_date' => '2026-02-01', 'payment_method' => 'cash']);
        $entries->saveIncome(null, ['description' => 'Room rental', 'amount' => '300', 'income_date' => '2026-03-15', 'payment_method' => 'cash']);
    });

    it('reports the day: patient income, other income, expenses and net', function () {
        $day = FinancialReport::forDay(today());

        expect($day->patientIncome())->toBe(350.0)
            ->and($day->otherIncome())->toBe(300.0)
            ->and($day->expenses())->toBe(120.0)
            ->and($day->net())->toBe(530.0);
    });

    it('reports by day and by month', function () {
        expect(FinancialReport::forMonth(today())->net())->toBe(-170.0)
            ->and(array_column(FinancialReport::forMonth(today())->daily(), 'net'))->toBe([-1000.0, 300.0, 530.0])
            ->and((new FinancialReport('2026-01-01', '2026-03-31'))->monthly())->toBe([
                ['label' => 'February 2026', 'patient_income' => 500.0, 'other_income' => 0.0, 'expenses' => 999.0, 'net' => -499.0],
                ['label' => 'March 2026', 'patient_income' => 650.0, 'other_income' => 300.0, 'expenses' => 1120.0, 'net' => -170.0],
            ]);
    });

    it('gives each doctor their patients and their share of split entries; the rest stays with the clinic', function () {
        $byDoctor = collect(FinancialReport::forMonth(today())->byDoctor())->keyBy('label');

        expect($byDoctor[$this->doctor->name])->toMatchArray(['patient_income' => 500.0, 'expenses' => 600.0, 'net' => -100.0])
            ->and($byDoctor[$this->otherDoctor->name])->toMatchArray(['patient_income' => 150.0, 'expenses' => 400.0, 'net' => -250.0])
            ->and($byDoctor['Clinic (not split)'])->toMatchArray(['other_income' => 300.0, 'expenses' => 120.0, 'net' => 180.0])
            ->and(FinancialReport::forMonth(today(), $this->doctor->id))
            ->revenue()->toBe(500.0)
            ->expenses()->toBe(600.0);
    });

    it('breaks money in and out down by payment method', function () {
        expect(FinancialReport::forMonth(today())->byPaymentMethod())->toBe([
            ['label' => 'Cash', 'patient_income' => 200.0, 'other_income' => 300.0, 'expenses' => 120.0, 'net' => 380.0],
            ['label' => 'Transfer', 'patient_income' => 450.0, 'other_income' => 0.0, 'expenses' => 1000.0, 'net' => -550.0],
        ]);
    });

    it('shows what was charged but not yet collected', function () {
        QueueEntry::factory()->for($this->doctor)->create(['amount' => '80.00']);
        QueueEntry::factory()->for($this->doctor)->create(['amount' => '90.00', 'status' => QueueStatus::Cancelled]);

        expect(FinancialReport::forDay(today())->outstanding())->toBe(80.0);
    });

    it('keeps the income of a doctor who was deactivated', function () {
        $this->otherDoctor->update(['is_active' => false]);

        expect(FinancialReport::forDay(today())->patientIncome())->toBe(350.0);
    });

    it('shows the reports page to admins in both languages', function () {
        $this->actingAs($this->admin)
            ->get(FinancialReports::getUrl())
            ->assertOk()
            ->assertSee('Financial reports');

        Livewire::test(RevenueByDoctor::class, ['pageFilters' => ['from' => '2026-03-01', 'until' => '2026-03-31', 'doctor_id' => null]])
            ->assertSee('By doctor')
            ->assertSee($this->otherDoctor->name)
            ->assertSee('-250.00');

        $this->admin->update(['locale' => 'ar']);

        $this->actingAs($this->admin->fresh())
            ->get(FinancialReports::getUrl())
            ->assertOk()
            ->assertSee('التقارير المالية');
    });

    it('lets admins filter the payments list by doctor and payment method', function () {
        $this->actingAs($this->admin);
        $mine = Payment::query()->whereHas('queueEntry', fn ($query) => $query->where('doctor_id', $this->doctor->id))->get();
        $theirs = Payment::query()->whereHas('queueEntry', fn ($query) => $query->where('doctor_id', $this->otherDoctor->id))->get();

        Livewire::test(ListPayments::class)
            ->filterTable('doctor', $this->doctor->id)
            ->assertCanSeeTableRecords($mine)
            ->assertCanNotSeeTableRecords($theirs)
            ->resetTableFilters()
            ->filterTable('payment_method', PaymentMethod::Cash->value)
            ->assertCanSeeTableRecords($mine->where('payment_method', PaymentMethod::Cash))
            ->assertCanNotSeeTableRecords($theirs);
    });

    describe('daily closing', function () {
        it('closes the day per doctor', function () {
            $closing = collect(FinancialReport::forDay(today())->closingByDoctor())->keyBy('label');

            expect($closing[$this->doctor->name])->toMatchArray(['patients' => 1, 'cash' => 200.0, 'transfer' => 0.0, 'refunds' => 0.0, 'collected' => 200.0])
                ->and($closing[$this->otherDoctor->name])->toMatchArray(['patients' => 1, 'cash' => 0.0, 'transfer' => 150.0, 'collected' => 150.0]);
        });

        it('shows reception what was collected, without the shares of other income and expenses', function () {
            $this->actingAs($this->receptionist)->get(DailyClosing::getUrl())->assertOk();

            Livewire::test(DailyClosingTable::class, ['pageFilters' => ['date' => '2026-03-15']])
                ->assertSee($this->doctor->name)
                ->assertSee('200.00')
                ->assertSee('Collected')
                ->assertDontSee('Other income');
        });

        it('shows admins the full closing', function () {
            $this->actingAs($this->admin);

            Livewire::test(DailyClosingTable::class, ['pageFilters' => ['date' => '2026-03-15']])
                ->assertSee('Other income')
                ->assertSee('Net');
        });

        it('is closed to doctors', function () {
            $this->actingAs(User::factory()->doctor($this->doctor)->create())
                ->get(DailyClosing::getUrl())
                ->assertForbidden();
        });
    });
});
