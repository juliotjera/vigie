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

        return (new MailMessage)
            ->subject(sprintf('[Vigie] %s — %s / %s', $this->alerte->niveau->libelle(), $ressource->equipement->nom, $ressource->libelle))
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line($this->alerte->message)
            ->action('Voir la ressource', route('ressources.show', $ressource))
            ->line('Une fois la situation traitée, marquez l\'alerte comme prise en charge dans Vigie.');
    }

    public function toTelegram(object $notifiable): string
    {
        $icone = $this->alerte->niveau === Niveau::Critique ? '🔴' : '🟠';

        return $icone.' Vigie — '.$this->alerte->niveau->libelle()."\n".$this->alerte->message;
    }
}
