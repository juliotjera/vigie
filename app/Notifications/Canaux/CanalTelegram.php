<?php

namespace App\Notifications\Canaux;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Canal de notification personnalisé : envoie le message via l'API Bot de Telegram. */
class CanalTelegram
{
    public function send(object $notifiable, Notification $notification): void
    {
        $chatId = $notifiable->routeNotificationFor('telegram', $notification);
        $token = config('vigie.telegram.token');

        if (blank($chatId) || blank($token)) {
            return;
        }

        try {
            $reponse = Http::timeout(5)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $notification->toTelegram($notifiable),
            ]);

            if ($reponse->failed()) {
                Log::warning('Envoi Telegram refusé', ['statut' => $reponse->status(), 'corps' => $reponse->body()]);
            }
        } catch (ConnectionException $e) {
            // Une panne de Telegram ne doit pas interrompre le cycle de supervision
            Log::warning('Telegram injoignable : '.$e->getMessage());
        }
    }
}
