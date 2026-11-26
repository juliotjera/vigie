<?php

namespace App\Services\Zabbix;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Client de l'API Zabbix 7.0.
 *
 * L'API n'est pas REST mais JSON-RPC 2.0 : chaque appel est un POST sur /api_jsonrpc.php
 * avec { "jsonrpc": "2.0", "method": "...", "params": {...}, "id": n }.
 * L'authentification se fait par un jeton d'API envoyé dans l'en-tête Authorization: Bearer.
 */
class ClientZabbix
{
    private int $idRequete = 0;

    public function __construct(
        private string $url,
        private ?string $token,
        private int $timeout = 10,
    ) {}

    public static function depuisConfiguration(): self
    {
        return new self(config('vigie.zabbix.url'), config('vigie.zabbix.token'), config('vigie.zabbix.timeout'));
    }

    public function appeler(string $methode, array $params = []): array
    {
        if (blank($this->token)) {
            throw new ZabbixException('Jeton d\'API Zabbix manquant (ZABBIX_TOKEN dans le fichier .env).');
        }

        try {
            $reponse = Http::withToken($this->token)
                ->acceptJson()
                ->timeout($this->timeout)
                ->post(rtrim($this->url, '/').'/api_jsonrpc.php', [
                    'jsonrpc' => '2.0',
                    'method' => $methode,
                    'params' => (object) $params,
                    'id' => ++$this->idRequete,
                ])
                ->throw();
        } catch (ConnectionException|RequestException $e) {
            throw new ZabbixException('Serveur Zabbix injoignable : '.$e->getMessage(), previous: $e);
        }

        if ($reponse->json('error')) {
            throw new ZabbixException(sprintf(
                'Erreur Zabbix (%s) : %s %s',
                $methode,
                $reponse->json('error.message'),
                $reponse->json('error.data'),
            ));
        }

        return $reponse->json('result') ?? [];
    }

    /** Hôtes supervisés avec leur adresse IP. */
    public function hotes(): array
    {
        return $this->appeler('host.get', [
            'output' => ['hostid', 'host', 'name'],
            'selectInterfaces' => ['ip'],
            'filter' => ['status' => 0], // hôtes activés uniquement
        ]);
    }

    /** Items dont la clé fait partie de $cles. */
    public function items(array $cles): array
    {
        return $this->appeler('item.get', [
            'output' => ['itemid', 'hostid', 'key_', 'name'],
            'filter' => ['key_' => $cles],
        ]);
    }

    /** Historique d'un item numérique (type 0 = flottant) entre deux horodatages. */
    public function historique(string $itemId, int $depuis, int $jusqua): array
    {
        return $this->appeler('history.get', [
            'output' => 'extend',
            'history' => 0,
            'itemids' => [$itemId],
            'time_from' => $depuis,
            'time_till' => $jusqua,
            'sortfield' => 'clock',
            'sortorder' => 'ASC',
        ]);
    }
}
