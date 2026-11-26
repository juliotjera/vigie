<?php

namespace Database\Factories;

use App\Enums\TypeRessource;
use App\Models\Equipement;
use App\Models\Ressource;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Ressource> */
class RessourceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'equipement_id' => Equipement::factory(),
            'type' => TypeRessource::Disque,
            'libelle' => 'Disque /',
            'seuil' => 90,
        ];
    }
}
