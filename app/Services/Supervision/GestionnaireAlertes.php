<?php

namespace App\Services\Supervision;

use App\Enums\Niveau;
use App\Models\Alerte;
use App\Models\Prevision;
use App\Models\Ressource;
use App\Models\User;
use App\Notifications\SaturationPrevue;
use Illuminate\Support\Facades\Notification;

/**
 * Règles d'alerte :
 *  1. on n'alerte que si le niveau s'aggrave (normal → attention, attention → critique...) ;
 *  2. pas de nouvelle alerte tant qu'une alerte de même gravité ou plus n'a pas été acquittée
 *     (évite d'inonder les admins quand une valeur oscille autour d'une limite) ;
 *  3. aucune alerte pendant une maintenance planifiée. À la fin de la maintenance, l'état est
 *     réévalué comme s'il était nouveau : un problème apparu pendant la maintenance est signalé.
 */
class GestionnaireAlertes
{
    public function verifier(Ressource $ressource, Prevision $nouvelle, ?Prevision $precedente): ?Alerte
    {
        if ($ressource->enMaintenance()) {
            return null;
        }

        $gravite = $nouvelle->niveau->gravite();
        $precedenteEnMaintenance = $precedente && $ressource->maintenance_jusqua
            && $precedente->calculee_le->lte($ressource->maintenance_jusqua);
        $graviteAvant = $precedenteEnMaintenance ? 0 : ($precedente?->niveau->gravite() ?? 0);

        if ($gravite === 0 || $gravite <= $graviteAvant) {
            return null;
        }

        $dejaSignalee = $ressource->alertes()
            ->nonAcquittees()
            ->get()
            ->contains(fn (Alerte $a) => $a->niveau->gravite() >= $gravite);

        if ($dejaSignalee) {
            return null;
        }

        $alerte = $ressource->alertes()->create([
            'prevision_id' => $nouvelle->id,
            'niveau' => $nouvelle->niveau,
            'message' => $this->message($ressource, $nouvelle),
        ]);

        $this->notifier($alerte);

        return $alerte;
    }

    private function message(Ressource $ressource, Prevision $prevision): string
    {
        $cible = $ressource->libelle.' sur '.$ressource->equipement->nom;

        if ($prevision->niveau === Niveau::Critique && $prevision->valeur_actuelle >= $ressource->seuil) {
            return sprintf('%s : seuil de %d %% atteint (%s %%).', $cible, $ressource->seuil, $this->nombre($prevision->valeur_actuelle));
        }

        return sprintf(
            '%s : saturation prévue le %s (%s), utilisation actuelle %s %%.',
            $cible,
            $prevision->saturation_prevue_le->translatedFormat('j F à H \h i'),
            $prevision->delaiLisible(),
            $this->nombre($prevision->valeur_actuelle),
        );
    }

    private function notifier(Alerte $alerte): void
    {
        $notification = new SaturationPrevue($alerte);

        Notification::send(User::where('role', User::ROLE_ADMIN)->get(), $notification);

        if (filled(config('vigie.telegram.token')) && filled(config('vigie.telegram.chat_id'))) {
            Notification::route('telegram', config('vigie.telegram.chat_id'))->notify($notification);
        }
    }

    private function nombre(float $valeur): string
    {
        return number_format($valeur, 1, ',', ' ');
    }
}
