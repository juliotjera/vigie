<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mesures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ressource_id')->constrained()->cascadeOnDelete();
            $table->timestamp('mesuree_le');
            $table->decimal('valeur', 6, 2); // taux d'utilisation en %

            // Empêche d'enregistrer deux fois la même mesure (collecte idempotente)
            $table->unique(['ressource_id', 'mesuree_le']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mesures');
    }
};
