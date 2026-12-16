<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chaque utilisateur crée ses propres workshops (import Markdown).
 * owner_id NULL = workshop de la plateforme (exemples), visible par tous.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workshops', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete();
            // L'auteur choisit de partager son cours dans l'espace public.
            $table->boolean('is_public')->default(false)->after('owner_id');
            $table->index(['owner_id', 'position']);
            $table->index(['is_public', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::table('workshops', function (Blueprint $table) {
            $table->dropIndex(['is_public', 'published_at']);
            $table->dropIndex(['owner_id', 'position']);
            $table->dropColumn('is_public');
            $table->dropConstrainedForeignId('owner_id');
        });
    }
};
