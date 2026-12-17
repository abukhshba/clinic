<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Money actually collected, as an append-only ledger. The queue entry keeps the amount charged;
 * patient, doctor, service and visit are reached through the queue entry.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('queue_entry_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('payment_method', 20);
            $table->dateTime('paid_at');
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Daily / monthly revenue reports.
            $table->index('paid_at');
        });

        // Payments recorded on queue entries before this table existed become ledger rows.
        DB::table('queue_entries')
            ->whereNotNull('payment_method')
            ->orderBy('id')
            ->each(function (object $entry): void {
                DB::table('payments')->insert([
                    'queue_entry_id' => $entry->id,
                    'amount' => $entry->amount,
                    'payment_method' => $entry->payment_method,
                    'paid_at' => $entry->checked_in_at,
                    'received_by' => $entry->created_by,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

        Schema::table('queue_entries', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('queue_entries', function (Blueprint $table) {
            $table->string('payment_method', 20)->nullable()->after('amount');
        });

        DB::table('payments')->orderBy('id')->each(function (object $payment): void {
            DB::table('queue_entries')->where('id', $payment->queue_entry_id)->update(['payment_method' => $payment->payment_method]);
        });

        Schema::dropIfExists('payments');
    }
};
