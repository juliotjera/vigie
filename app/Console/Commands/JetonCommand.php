<?php

namespace App\Console\Commands;

use App\Models\Journal;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('vigie:jeton {email : Compte auquel rattacher le jeton} {nom=integration : Usage du jeton, ex. grafana}')]
#[Description('Crée un jeton d\'accès à l\'API REST (affiché une seule fois)')]
class JetonCommand extends Command
{
    public function handle(): int
    {
        $utilisateur = User::where('email', $this->argument('email'))->where('actif', true)->first();

        if ($utilisateur === null) {
            $this->error('Aucun compte actif avec cette adresse.');

            return self::FAILURE;
        }

        $jeton = $utilisateur->createToken($this->argument('nom'));
        Journal::noter('utilisateur.jeton', "Jeton d'API « {$this->argument('nom')} » créé pour {$utilisateur->name}.", $utilisateur);

        $this->info('Jeton créé. Copiez-le maintenant, il ne sera plus affiché :');
        $this->line($jeton->plainTextToken);
        $this->newLine();
        $this->line('Exemple : curl -H "Authorization: Bearer '.$jeton->plainTextToken.'" '.url('/api/ressources'));

        return self::SUCCESS;
    }
}
