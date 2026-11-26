<?php

namespace App\Notifications;

use App\Enums\Niveau;
use App\Models\Alerte;
use App\Notifications\Canaux\CanalTelegram;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SaturationPrevue extends Notification
{
    public function __construct(public Alerte $alerte) {}

    /** Les administrateurs reçoivent un e-mail, le groupe de l'équipe reçoit un message Telegram. */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable ? [CanalTelegram::class] : ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $ressource = $this->alerte->ressource;

        $mail = (new MailMessage)
            ->subject(sprintf('[Vigie] %s : %s sur %s', $this->alerte->niveau->libelle(), $ressource->libelle, $ressource->equipement->nom))
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line($this->alerte->message)
            ->line('Premières vérifications :');

        foreach ($ressource->type->conseils() as $i => $conseil) {
            $mail->line(($i + 1).'. '.$conseil['action'].($conseil['commande'] ? ' : '.$conseil['commande'] : ''));
        }

        return $mail
            ->action('Voir la ressource', route('ressources.show', $ressource))
            ->line('Une fois la situation traitée, marquez l\'alerte comme prise en charge dans Vigie.');
    }

    public function toTelegram(object $notifiable): string
    {
        $icone = $this->alerte->niveau === Niveau::Critique ? '🔴' : '🟠';
        $premier = $this->alerte->ressource->type->conseils()[0];

        return $icone.' Vigie, '.mb_strtolower($this->alerte->niveau->libelle())."\n"
            .$this->alerte->message."\n"
            .'À faire d\'abord : '.$premier['action'].($premier['commande'] ? ' ('.$premier['commande'].')' : '');
    }
}
