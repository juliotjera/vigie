<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Comptes de démonstration (mot de passe : password). À changer en production. */
class ComptesSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create(['name' => 'Administrateur réseau', 'email' => 'admin@vigie.test']);
        User::factory()->create(['name' => 'Technicien (lecture)', 'email' => 'lecteur@vigie.test']);
    }
}
