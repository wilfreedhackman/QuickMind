<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 16)->default('student')->after('password');
            $table->foreignId('cohort_id')->nullable()->after('role')->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('daily_goal_minutes')->default(30)->after('theme');
            $table->time('reminder_time')->nullable()->after('daily_goal_minutes');
            $table->string('timezone', 64)->default('Africa/Casablanca')->after('reminder_time');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cohort_id');
            $table->dropColumn(['role', 'daily_goal_minutes', 'reminder_time', 'timezone']);
        });
    }
};
