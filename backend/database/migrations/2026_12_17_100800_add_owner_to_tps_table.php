<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chaque utilisateur crée ses propres TP SQL (import Markdown, docs/12).
 * owner_id NULL = TP de la plateforme (database/tps, tp:sync), visible par tous.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tps', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_public')->default(false)->after('owner_id');
            $table->index(['owner_id', 'position']);
            $table->index(['is_public', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::table('tps', function (Blueprint $table) {
            $table->dropIndex(['is_public', 'published_at']);
            $table->dropIndex(['owner_id', 'position']);
            $table->dropColumn('is_public');
            $table->dropConstrainedForeignId('owner_id');
        });
    }
};
