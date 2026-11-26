<?php

namespace Database\Seeders;

use App\Enums\TypeEquipement;
use App\Enums\TypeRessource;
use App\Models\Equipement;
use App\Models\User;
use App\Services\Supervision\CycleSupervision;
use Illuminate\Database\Seeder;

/**
 * Données de démonstration : la maquette réseau décrite dans infra/01-maquette-reseau.md.
 * En mode simulation, le premier cycle récupère 14 jours d'historique pour chaque ressource.
 */
class DatabaseSeeder extends Seeder
{
    public function run(CycleSupervision $cycle): void
    {
        User::factory()->admin()->create(['name' => 'Administrateur réseau', 'email' => 'admin@vigie.test']);
        User::factory()->create(['name' => 'Technicien (lecture)', 'email' => 'lecteur@vigie.test']);

        $maquette = [
            ['pfsense', TypeEquipement::PareFeu, '192.168.10.1', 'Pare-feu / routeur pfSense CE (passerelle LAN, sortie WAN)', [
                [TypeRessource::Wan, 'Bande passante WAN'],
                [TypeRessource::Ram, 'Mémoire'],
            ]],
            ['srv-supervision', TypeEquipement::Serveur, '192.168.10.20', 'Ubuntu 24.04 — Zabbix 7.0 LTS', [
                [TypeRessource::Disque, 'Disque /'],
                [TypeRessource::Ram, 'Mémoire'],
            ]],
            ['srv-web', TypeEquipement::Serveur, '192.168.20.10', 'Ubuntu 24.04 — Nginx, application intranet', [
                [TypeRessource::Disque, 'Disque /'],
                [TypeRessource::Ram, 'Mémoire'],
            ]],
            ['srv-bdd', TypeEquipement::Serveur, '192.168.20.11', 'Ubuntu 24.04 — MariaDB', [
                [TypeRessource::Disque, 'Disque /'],
                [TypeRessource::Ram, 'Mémoire'],
            ]],
            ['srv-fichiers', TypeEquipement::Serveur, '192.168.20.12', 'Ubuntu 24.04 — Samba (partages)', [
                [TypeRessource::Disque, 'Disque /'],
                [TypeRessource::Ram, 'Mémoire'],
            ]],
        ];

        foreach ($maquette as [$nom, $type, $ip, $description, $ressources]) {
            $equipement = Equipement::create([
                'nom' => $nom, 'type' => $type, 'adresse_ip' => $ip, 'description' => $description,
            ]);

            foreach ($ressources as [$typeRessource, $libelle]) {
                $equipement->ressources()->create([
                    'type' => $typeRessource,
                    'libelle' => $libelle,
                    'seuil' => $typeRessource->seuilParDefaut(),
                ]);
            }
        }

        if (config('vigie.source') === 'simulation') {
            $cycle->executer();
        }
    }
}
