<?php

namespace App\Models;

use App\Enums\Niveau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Résultat d'un calcul de prévision pour une ressource.
 * Droite de tendance : valeur(t) = ordonnee + pente_par_jour × (jours écoulés depuis calculee_le).
 */
#[Fillable([
    'ressource_id', 'niveau', 'tendance', 'nettoyage_detecte_le', 'valeur_actuelle', 'pente_par_jour', 'ordonnee',
    'fiabilite', 'nb_mesures', 'saturation_prevue_le', 'calculee_le',
])]
class Prevision extends Model
{
    use Prunable;

    protected function casts(): array
    {
        return [
            'niveau' => Niveau::class,
            'valeur_actuelle' => 'float',
            'pente_par_jour' => 'float',
            'ordonnee' => 'float',
            'fiabilite' => 'float',
            'saturation_prevue_le' => 'datetime',
            'nettoyage_detecte_le' => 'datetime',
            'calculee_le' => 'datetime',
        ];
    }

    public function ressource(): BelongsTo
    {
        return $this->belongsTo(Ressource::class);
    }

    public function alertes(): HasMany
    {
        return $this->hasMany(Alerte::class);
    }

    /** Valeur donnée par la droite de tendance à une date. */
    public function valeurEstimeeA(Carbon $date): ?float
    {
        if ($this->pente_par_jour === null) {
            return null;
        }

        $jours = $this->calculee_le->diffInSeconds($date, false) / 86400;

        return $this->ordonnee + $this->pente_par_jour * $jours;
    }

    /** Temps restant avant saturation, par exemple « dans 3 jours ». */
    public function delaiLisible(): ?string
    {
        if ($this->saturation_prevue_le === null) {
            return null;
        }

        if ($this->saturation_prevue_le->lte($this->calculee_le)) {
            return 'seuil atteint';
        }

        return 'dans '.$this->calculee_le->diffForHumans($this->saturation_prevue_le, [
            'syntax' => Carbon::DIFF_ABSOLUTE,
            'parts' => 1,
        ]);
    }

    /** Purge des anciennes prévisions, sauf celles qui ont déclenché une alerte. */
    public function prunable(): Builder
    {
        return static::where('calculee_le', '<', now()->subDays(config('vigie.retention_jours')))
            ->whereDoesntHave('alertes');
    }
}
