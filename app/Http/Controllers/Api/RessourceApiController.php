<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RessourceResource;
use App\Models\Ressource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RessourceApiController extends Controller
{
    /** GET /api/ressources?niveau=critique */
    public function index(Request $request): AnonymousResourceCollection
    {
        $ressources = Ressource::surveillees()
            ->with(['equipement', 'dernierePrevision'])
            ->get()
            ->when($request->query('niveau'), fn ($c, $niveau) => $c->filter(fn ($r) => $r->dernierePrevision?->niveau->value === $niveau))
            ->values();

        return RessourceResource::collection($ressources);
    }

    /** GET /api/ressources/{id}?heures=24 : la ressource et ses mesures récentes */
    public function show(Request $request, Ressource $ressource): RessourceResource
    {
        $heures = min(168, max(1, (int) $request->query('heures', 24)));

        $ressource->load(['equipement', 'dernierePrevision', 'mesures' => fn ($q) => $q
            ->where('mesuree_le', '>', now()->subHours($heures))
            ->orderBy('mesuree_le'),
        ]);

        return new RessourceResource($ressource);
    }
}
