<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            // Shows the pregnancy tools to this doctor (OB/GYN), not to e.g. the pediatrician.
            $table->boolean('handles_pregnancies')->default(false)->after('is_active');
        });

        // Existing OB/GYN doctors; admins can change it on the doctor form.
        DB::table('doctors')
            ->where(fn ($query) => $query
                ->where('specialty', 'like', '%Gyn%')
                ->orWhere('specialty', 'like', '%Obstetric%')
                ->orWhere('specialty', 'like', '%نساء%')
                ->orWhere('specialty', 'like', '%توليد%'))
            ->update(['handles_pregnancies' => true]);
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            $table->dropColumn('handles_pregnancies');
        });
    }
};
