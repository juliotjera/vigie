<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'actif'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_LECTEUR = 'lecteur';

    /** Valeurs par défaut identiques à celles de la base, disponibles avant même l'enregistrement. */
    protected $attributes = [
        'role' => self::ROLE_LECTEUR,
        'actif' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'actif' => 'boolean',
        ];
    }

    public function libelleRole(): string
    {
        return $this->estAdmin() ? 'Administrateur' : 'Lecture seule';
    }

    public function estAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }
}
