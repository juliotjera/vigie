<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Journal d'audit : qui a fait quoi, quand et depuis quelle adresse.
 * Les entrées ne sont jamais modifiées ni supprimées depuis l'application.
 */
#[Table('journal')]
#[Fillable(['user_id', 'action', 'description', 'adresse_ip'])]
class Journal extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Ajoute une entrée pour l'utilisateur connecté (ou pour $auteur si précisé). */
    public static function noter(string $action, string $description, ?User $auteur = null): self
    {
        return static::create([
            'user_id' => $auteur?->id ?? auth()->id(),
            'action' => $action,
            'description' => $description,
            'adresse_ip' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
