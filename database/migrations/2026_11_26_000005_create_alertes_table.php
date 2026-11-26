<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alertes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ressource_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prevision_id')->constrained()->cascadeOnDelete();
            $table->string('niveau'); // attention | critique
            $table->string('message');
            $table->foreignId('acquittee_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acquittee_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alertes');
    }
};
