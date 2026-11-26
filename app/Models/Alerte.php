<?php

namespace App\Models;

use App\Enums\Niveau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['ressource_id', 'prevision_id', 'niveau', 'message', 'acquittee_par', 'acquittee_le'])]
class Alerte extends Model
{
    protected function casts(): array
    {
        return [
            'niveau' => Niveau::class,
            'acquittee_le' => 'datetime',
        ];
    }

    public function ressource(): BelongsTo
    {
        return $this->belongsTo(Ressource::class);
    }

    public function prevision(): BelongsTo
    {
        return $this->belongsTo(Prevision::class);
    }

    public function acquereur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acquittee_par');
    }

    public function scopeNonAcquittees(Builder $query): void
    {
        $query->whereNull('acquittee_le');
    }
}
