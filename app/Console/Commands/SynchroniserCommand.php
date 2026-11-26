<?php

namespace App\Console\Commands;

use App\Services\Zabbix\SynchroniseurZabbix;
use App\Services\Zabbix\ZabbixException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('vigie:synchroniser')]
#[Description('Importe les hôtes et les items (disque, mémoire, WAN) depuis Zabbix')]
class SynchroniserCommand extends Command
{
    public function handle(SynchroniseurZabbix $synchroniseur): int
    {
        try {
            $resultat = $synchroniseur->synchroniser();
        } catch (ZabbixException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("{$resultat['equipements']} équipement(s) et {$resultat['ressources']} ressource(s) synchronisés.");

        return self::SUCCESS;
    }
}
