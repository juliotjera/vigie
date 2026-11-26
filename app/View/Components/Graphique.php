<?php

namespace App\View\Components;

use App\Models\Prevision;
use App\Models\Ressource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Graphique SVG calculé côté serveur (aucune bibliothèque JavaScript) :
 * historique des mesures, droite de tendance prolongée dans le futur, seuil et point de saturation.
 */
class Graphique extends Component
{
    public int $largeur = 800;

    public int $gauche = 38;

    public int $droite = 14;

    public int $haut = 12;

    public int $bas = 26;

    public string $courbe = '';

    public string $aire = '';

    public ?array $projection = null;

    public ?array $saturation = null;

    public float $ySeuil;

    public float $xMaintenant;

    public array $graduationsX = [];

    public array $graduationsY = [];

    private int $tDebut;

    private int $tFin;

    /**
     * @param  Collection<int, \App\Models\Mesure>  $mesures
     */
    public function __construct(
        public Ressource $ressource,
        public Collection $mesures,
        public ?Prevision $prevision = null,
        public int $hauteur = 260,
        public bool $compact = false,
    ) {
        $maintenant = $prevision?->calculee_le ?? now();
        $this->tDebut = $mesures->first()?->mesuree_le->getTimestamp() ?? $maintenant->copy()->subDays(7)->getTimestamp();
        $tMaintenant = $maintenant->getTimestamp();
        $duree = max(3600, $tMaintenant - $this->tDebut);

        // Fenêtre future affichée : jusqu'à la saturation si elle est proche, sinon 40 % de l'historique
        $avenir = (int) ($duree * 0.4);
        if ($prevision?->saturation_prevue_le && $prevision->saturation_prevue_le->getTimestamp() > $tMaintenant) {
            $avenir = min($avenir, max(3 * 3600, (int) (($prevision->saturation_prevue_le->getTimestamp() - $tMaintenant) * 1.15)));
        }
        $this->tFin = $tMaintenant + $avenir;

        $this->xMaintenant = $this->x($tMaintenant);
        $this->ySeuil = $this->y($ressource->seuil);

        $this->tracerCourbe($mesures);
        $this->tracerProjection($maintenant);
        $this->graduer();
    }

    private function x(int $t): float
    {
        $utile = $this->largeur - $this->gauche - $this->droite;

        return round($this->gauche + ($t - $this->tDebut) / ($this->tFin - $this->tDebut) * $utile, 1);
    }

    private function y(float $valeur): float
    {
        $utile = $this->hauteur - $this->haut - $this->bas;

        return round($this->haut + (1 - min(100, max(0, $valeur)) / 100) * $utile, 1);
    }

    /** Moyenne par tranche pour garder au plus 180 points, quel que soit le nombre de mesures. */
    private function tracerCourbe(Collection $mesures): void
    {
        if ($mesures->isEmpty()) {
            return;
        }

        $taille = max(1, (int) ceil($mesures->count() / 180));
        $points = $mesures->chunk($taille)->map(fn (Collection $paquet) => [
            $this->x((int) $paquet->avg(fn ($m) => $m->mesuree_le->getTimestamp())),
            $this->y($paquet->avg('valeur')),
        ])->values();

        $this->courbe = $points->map(fn ($p) => $p[0].','.$p[1])->implode(' ');

        $base = $this->hauteur - $this->bas;
        $this->aire = 'M'.$points->first()[0].','.$base.' L'.$this->courbe.' L'.$points->last()[0].','.$base.' Z';
    }

    private function tracerProjection(Carbon $maintenant): void
    {
        $p = $this->prevision;

        if ($p?->pente_par_jour === null) {
            return;
        }

        $fin = Carbon::createFromTimestamp($this->tFin, $maintenant->timezone);
        $this->projection = [
            'x1' => $this->xMaintenant, 'y1' => $this->y($p->valeurEstimeeA($maintenant)),
            'x2' => $this->x($this->tFin), 'y2' => $this->y($p->valeurEstimeeA($fin)),
        ];

        if ($p->saturation_prevue_le && $p->saturation_prevue_le->getTimestamp() <= $this->tFin) {
            $this->saturation = [
                'x' => $this->x(max($maintenant->getTimestamp(), $p->saturation_prevue_le->getTimestamp())),
                'y' => $this->ySeuil,
                'texte' => $p->saturation_prevue_le->translatedFormat('D j M, H \h i'),
            ];
        }
    }

    private function graduer(): void
    {
        foreach ([0, 25, 50, 75, 100] as $v) {
            $this->graduationsY[] = ['y' => $this->y($v), 'texte' => $v.' %'];
        }

        // Une graduation par jour (à minuit), ou toutes les 6 h sur une période courte
        $duree = $this->tFin - $this->tDebut;
        $pas = $duree > 3 * 86400 ? 86400 : 6 * 3600;
        $t = Carbon::createFromTimestamp($this->tDebut, config('app.timezone'))->startOfDay();
        $espacementMin = $this->compact ? 90 : 60;
        $dernierX = -INF;

        for (; $t->getTimestamp() <= $this->tFin; $t->addSeconds($pas)) {
            $x = $this->x($t->getTimestamp());
            if ($x >= $this->gauche && $x - $dernierX >= $espacementMin) {
                $this->graduationsX[] = ['x' => $x, 'texte' => $pas === 86400 ? $t->translatedFormat('D d/m') : $t->format('H\h')];
                $dernierX = $x;
            }
        }
    }

    public function render(): View
    {
        return view('components.graphique');
    }
}
