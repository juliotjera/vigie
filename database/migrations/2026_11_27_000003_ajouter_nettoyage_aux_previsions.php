<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('previsions', function (Blueprint $table) {
            // Renseigné quand un nettoyage du disque a été détecté : seules les mesures suivantes sont utilisées
            $table->timestamp('nettoyage_detecte_le')->nullable()->after('tendance');
        });
    }

    public function down(): void
    {
        Schema::table('previsions', fn (Blueprint $table) => $table->dropColumn('nettoyage_detecte_le'));
    }
};
