<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AlerteResource;
use App\Models\Alerte;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AlerteApiController extends Controller
{
    /** GET /api/alertes (à traiter) ou /api/alertes?etat=toutes */
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $alertes = Alerte::query()
            ->when($request->query('etat') !== 'toutes', fn ($q) => $q->nonAcquittees())
            ->latest()
            ->latest('id')
            ->paginate(50);

        return AlerteResource::collection($alertes);
    }
}
