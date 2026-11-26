<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Alerte */
class AlerteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'niveau' => $this->niveau->value,
            'message' => $this->message,
            'ressource_id' => $this->ressource_id,
            'emise_le' => $this->created_at->toIso8601String(),
            'prise_en_charge_le' => $this->acquittee_le?->toIso8601String(),
        ];
    }
}
