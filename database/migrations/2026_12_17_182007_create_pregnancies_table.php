<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pregnancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            // The following doctor, when known.
            $table->foreignId('doctor_id')->nullable()->constrained()->restrictOnDelete();
            // LMP may be unknown (EDD from ultrasound); at least one of LMP / EDD is required by the application.
            $table->date('last_menstrual_period')->nullable();
            $table->date('pregnancy_start_date')->nullable();
            $table->date('expected_delivery_date');
            $table->string('status', 20)->default('ongoing');
            $table->text('notes')->nullable();
            $table->timestamps();

            // A patient's pregnancies, current one first.
            $table->index(['patient_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pregnancies');
    }
};
