<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Nullable: a user without a role (e.g. self-registered) cannot open the dashboard until an admin assigns one.
            $table->string('role', 20)->nullable()->after('password');
            $table->string('locale', 5)->default('ar')->after('role');
            // One login per doctor record; optional for doctor accounts and unused for other roles.
            $table->foreignId('doctor_id')->nullable()->unique()->after('locale')->constrained()->nullOnDelete();
        });

        // Users that existed before roles were introduced are the clinic owners.
        DB::table('users')->update(['role' => 'admin']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('doctor_id');
            $table->dropColumn(['role', 'locale']);
        });
    }
};
