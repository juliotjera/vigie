<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ressources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipement_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // disque | ram | wan
            $table->string('libelle');
            $table->string('zabbix_itemid')->nullable();
            $table->unsignedTinyInteger('seuil'); // en %, ex. 90
            $table->timestamp('derniere_collecte_le')->nullable();
            $table->timestamps();

            $table->unique(['equipement_id', 'libelle']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ressources');
    }
};
