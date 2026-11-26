<?php

namespace App\Http\Controllers;

use App\Jobs\LancerCycleSupervision;
use Illuminate\Http\RedirectResponse;

class CycleController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        LancerCycleSupervision::dispatch();

        return back()->with('succes', 'Actualisation lancée : les nouvelles mesures sont collectées et les prévisions recalculées.');
    }
}
