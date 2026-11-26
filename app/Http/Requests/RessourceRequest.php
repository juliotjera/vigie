<?php

namespace App\Http\Requests;

use App\Enums\TypeRessource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RessourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('administrer');
    }

    public function rules(): array
    {
        $ressource = $this->route('ressource');
        $equipementId = $ressource?->equipement_id ?? $this->route('equipement')->id;

        return [
            'type' => ['required', Rule::enum(TypeRessource::class)],
            'libelle' => [
                'required', 'string', 'max:60',
                Rule::unique('ressources')->where('equipement_id', $equipementId)->ignore($ressource),
            ],
            'seuil' => ['required', 'integer', 'between:50,100'],
            'zabbix_itemid' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function attributes(): array
    {
        return ['libelle' => 'libellé', 'zabbix_itemid' => 'identifiant d\'item Zabbix'];
    }
}
