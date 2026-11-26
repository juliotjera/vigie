<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('previsions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ressource_id')->constrained()->cascadeOnDelete();
            $table->string('niveau'); // ok | attention | critique | inconnu
            $table->string('tendance')->nullable(); // fond (7 j) | recente (6 h) : celle qui a donné la date retenue
            $table->decimal('valeur_actuelle', 6, 2)->nullable();
            $table->double('pente_par_jour')->nullable(); // points de % gagnés par jour
            $table->double('ordonnee')->nullable(); // valeur donnée par la droite à calculee_le
            $table->decimal('fiabilite', 4, 3)->nullable(); // coefficient R² entre 0 et 1
            $table->unsignedInteger('nb_mesures');
            $table->timestamp('saturation_prevue_le')->nullable();
            $table->timestamp('calculee_le');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('previsions');
    }
};
