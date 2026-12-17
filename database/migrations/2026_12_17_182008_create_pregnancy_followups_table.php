<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pregnancy_followups', function (Blueprint $table) {
            $table->id();
            // Patient and doctor come from the pregnancy and the visit; they are not repeated here.
            $table->foreignId('pregnancy_id')->constrained()->restrictOnDelete();
            $table->foreignId('visit_id')->constrained()->restrictOnDelete();
            $table->date('followup_date');
            $table->string('blood_pressure', 20)->nullable();
            $table->decimal('weight', 5, 2)->nullable();
            $table->text('symptoms')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // One follow-up per pregnancy per visit; also the pregnancy's follow-up list.
            $table->unique(['pregnancy_id', 'visit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pregnancy_followups');
    }
};
