<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            // Unique: one consultation per queue entry.
            $table->foreignId('queue_entry_id')->unique()->constrained()->restrictOnDelete();
            $table->string('visit_type', 20)->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('started_at');
            $table->dateTime('completed_at')->nullable();
            $table->string('status', 20)->default('in_progress');
            $table->timestamps();

            // Patient history and the doctor's own records, newest first.
            $table->index(['patient_id', 'started_at']);
            $table->index(['doctor_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
