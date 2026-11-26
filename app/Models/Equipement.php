<?php

namespace App\Models;

use App\Enums\TypeEquipement;
use Database\Factories\EquipementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nom', 'type', 'adresse_ip', 'description', 'zabbix_hostid', 'actif'])]
class Equipement extends Model
{
    /** @use HasFactory<EquipementFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => TypeEquipement::class,
            'actif' => 'boolean',
        ];
    }

    public function ressources(): HasMany
    {
        return $this->hasMany(Ressource::class);
    }
}
