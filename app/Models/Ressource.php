<?php

namespace App\Models;

use App\Enums\TypeRessource;
use Database\Factories\RessourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Une ressource surveillée sur un équipement (disque, mémoire, lien WAN).
 * Toutes les valeurs sont des taux d'utilisation en %.
 */
#[Fillable([
    'equipement_id', 'type', 'libelle', 'zabbix_itemid', 'seuil', 'derniere_collecte_le',
    'maintenance_jusqua', 'maintenance_motif',
])]
class Ressource extends Model
{
    /** @use HasFactory<RessourceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => TypeRessource::class,
            'seuil' => 'integer',
            'derniere_collecte_le' => 'datetime',
            'maintenance_jusqua' => 'datetime',
        ];
    }

    /** Pendant une maintenance planifiée, les prévisions continuent mais aucune alerte n'est envoyée. */
    public function enMaintenance(): bool
    {
        return $this->maintenance_jusqua?->isFuture() ?? false;
    }

    public function equipement(): BelongsTo
    {
        return $this->belongsTo(Equipement::class);
    }

    public function mesures(): HasMany
    {
        return $this->hasMany(Mesure::class);
    }

    public function previsions(): HasMany
    {
        return $this->hasMany(Prevision::class);
    }

    public function dernierePrevision(): HasOne
    {
        return $this->hasOne(Prevision::class)->latestOfMany();
    }

    public function alertes(): HasMany
    {
        return $this->hasMany(Alerte::class);
    }

    /** Ressources des équipements actifs uniquement. */
    public function scopeSurveillees(Builder $query): void
    {
        $query->whereHas('equipement', fn (Builder $q) => $q->where('actif', true));
    }

    /** Clé utilisée par la source de simulation, par exemple « srv-web|Disque / ». */
    public function cleSimulation(): string
    {
        return $this->equipement->nom.'|'.$this->libelle;
    }
}
