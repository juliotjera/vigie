<?php

namespace App\Jobs;

use App\Services\Supervision\CycleSupervision;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Cycle lancé depuis l'interface (bouton « Lancer un cycle »), exécuté en arrière-plan. */
class LancerCycleSupervision implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    // Un seul cycle à la fois, même si l'admin clique plusieurs fois
    public int $uniqueFor = 300;

    public function handle(CycleSupervision $cycle): void
    {
        $cycle->executer();
    }
}
