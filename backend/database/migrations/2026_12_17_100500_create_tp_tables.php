<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tps', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16);
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('summary');
            $table->unsignedTinyInteger('difficulty')->default(1);
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->text('schema_sql');
            $table->text('seed_sql');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('unlocks_after_tp_id')->nullable()->constrained('tps')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('tp_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tp_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('title');
            $table->text('instructions');
            $table->text('solution_sql');
            $table->string('check_mode', 24)->default('unordered');
            $table->json('hints');
            $table->unsignedSmallInteger('max_points')->default(10);
            $table->timestamps();
            $table->unique(['tp_id', 'position']);
        });

        Schema::create('tp_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tp_exercise_id')->constrained()->cascadeOnDelete();
            $table->text('submitted_sql');
            $table->boolean('is_correct')->default(false);
            $table->unsignedTinyInteger('hints_used')->default(0);
            $table->unsignedSmallInteger('points')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'tp_exercise_id']);
        });

        // Indices révélés par étudiant et par exercice (nécessaire pour le calcul des points).
        Schema::create('tp_hint_reveals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tp_exercise_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('hint_index');
            $table->timestamps();
            $table->unique(['user_id', 'tp_exercise_id', 'hint_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tp_hint_reveals');
        Schema::dropIfExists('tp_attempts');
        Schema::dropIfExists('tp_exercises');
        Schema::dropIfExists('tps');
    }
};
