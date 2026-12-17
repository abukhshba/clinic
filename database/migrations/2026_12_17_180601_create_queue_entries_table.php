<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_entries', function (Blueprint $table) {
            $table->id();
            // Restrict: queue history is never deleted together with its patient, doctor or service.
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            // Null for walk-ins. Unique: an appointment can be checked in only once.
            $table->foreignId('appointment_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            // The clinic day the number belongs to; numbering restarts per doctor and day.
            $table->date('queue_date');
            $table->unsignedSmallInteger('queue_number');
            $table->dateTime('checked_in_at');
            $table->dateTime('consultation_started_at')->nullable();
            $table->dateTime('consultation_completed_at')->nullable();
            $table->string('status', 20)->default('waiting');
            // The amount actually charged at check-in; there is no fixed service price.
            $table->decimal('amount', 10, 2);
            // Null while nothing has been collected.
            $table->string('payment_method', 20)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Backstop against duplicate numbers from concurrent check-ins; also serves each doctor's daily queue.
            $table->unique(['doctor_id', 'queue_date', 'queue_number']);
            // The receptionist's "all queues today" view.
            $table->index(['queue_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_entries');
    }
};
