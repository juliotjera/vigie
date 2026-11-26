<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Ressource */
class RessourceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $p = $this->dernierePrevision;

        return [
            'id' => $this->id,
            'equipement' => [
                'nom' => $this->equipement->nom,
                'type' => $this->equipement->type->value,
                'adresse_ip' => $this->equipement->adresse_ip,
            ],
            'libelle' => $this->libelle,
            'type' => $this->type->value,
            'seuil' => $this->seuil,
            'en_maintenance' => $this->enMaintenance(),
            'prevision' => $p ? [
                'niveau' => $p->niveau->value,
                'valeur_actuelle' => $p->valeur_actuelle,
                'pente_par_jour' => $p->pente_par_jour !== null ? round($p->pente_par_jour, 3) : null,
                'saturation_prevue_le' => $p->saturation_prevue_le?->toIso8601String(),
                'r2' => $p->fiabilite,
                'tendance' => $p->tendance,
                'calculee_le' => $p->calculee_le->toIso8601String(),
            ] : null,
            'mesures' => $this->whenLoaded('mesures', fn () => $this->mesures->map(fn ($m) => [
                'date' => $m->mesuree_le->toIso8601String(),
                'valeur' => $m->valeur,
            ])),
            'lien' => route('ressources.show', $this->resource),
        ];
    }
}
