<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ressources', function (Blueprint $table) {
            // Pendant une maintenance, les prévisions continuent mais aucune alerte n'est envoyée
            $table->timestamp('maintenance_jusqua')->nullable()->after('seuil');
            $table->string('maintenance_motif')->nullable()->after('maintenance_jusqua');
        });
    }

    public function down(): void
    {
        Schema::table('ressources', fn (Blueprint $table) => $table->dropColumn(['maintenance_jusqua', 'maintenance_motif']));
    }
};
