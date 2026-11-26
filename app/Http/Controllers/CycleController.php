<?php

namespace App\Http\Controllers;

use App\Jobs\LancerCycleSupervision;
use Illuminate\Http\RedirectResponse;

class CycleController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        LancerCycleSupervision::dispatch();

        return back()->with('succes', 'Cycle de supervision lancé : collecte des mesures et recalcul des prévisions.');
    }
}
