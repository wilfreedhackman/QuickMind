<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qa_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workshop_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('short_title');
            $table->text('question');
            $table->text('hint');
            $table->text('answer_md');
            $table->text('code_example')->nullable();
            $table->string('code_language', 32)->nullable();
            $table->timestamps();
        });

        Schema::create('qa_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('qa_card_id')->constrained()->cascadeOnDelete();
            $table->string('verdict', 16);
            $table->timestamp('reviewed_at');
            $table->date('next_review_on')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'qa_card_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qa_reviews');
        Schema::dropIfExists('qa_cards');
    }
};
