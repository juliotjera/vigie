<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['ressource_id', 'mesuree_le', 'valeur'])]
class Mesure extends Model
{
    use Prunable;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'mesuree_le' => 'datetime',
            'valeur' => 'float',
        ];
    }

    public function ressource(): BelongsTo
    {
        return $this->belongsTo(Ressource::class);
    }

    /** Purge automatique (php artisan model:prune) des mesures trop anciennes. */
    public function prunable(): Builder
    {
        return static::where('mesuree_le', '<', now()->subDays(config('vigie.retention_jours')));
    }
}
