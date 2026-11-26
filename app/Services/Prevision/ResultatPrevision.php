<?php

namespace App\Services\Prevision;

use App\Enums\Niveau;
use Illuminate\Support\Carbon;

final readonly class ResultatPrevision
{
    public function __construct(
        public Niveau $niveau,
        public int $nbMesures,
        public ?float $valeurActuelle = null,
        public ?string $tendance = null,
        public ?float $penteParJour = null,
        public ?float $ordonnee = null,
        public ?float $fiabilite = null,
        public ?Carbon $saturationPrevueLe = null,
        public ?Carbon $nettoyageDetecteLe = null,
    ) {}
}
