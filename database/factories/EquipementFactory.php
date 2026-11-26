<?php

namespace Database\Factories;

use App\Enums\TypeEquipement;
use App\Models\Equipement;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Equipement> */
class EquipementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nom' => 'srv-'.fake()->unique()->word(),
            'type' => TypeEquipement::Serveur,
            'adresse_ip' => fake()->localIpv4(),
            'actif' => true,
        ];
    }
}
