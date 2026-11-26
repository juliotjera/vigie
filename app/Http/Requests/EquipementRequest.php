<?php

namespace App\Http\Requests;

use App\Enums\TypeEquipement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EquipementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('administrer');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['actif' => $this->boolean('actif')]);
    }

    public function rules(): array
    {
        $equipement = $this->route('equipement');

        return [
            'nom' => ['required', 'string', 'max:60', 'regex:/^[a-zA-Z0-9._-]+$/', Rule::unique('equipements')->ignore($equipement)],
            'type' => ['required', Rule::enum(TypeEquipement::class)],
            'adresse_ip' => ['required', 'ip'],
            'description' => ['nullable', 'string', 'max:255'],
            'zabbix_hostid' => ['nullable', 'string', 'max:20', Rule::unique('equipements')->ignore($equipement)],
            'actif' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['nom.regex' => 'Le nom d\'hôte ne doit contenir que des lettres, chiffres, points, tirets ou soulignés.'];
    }

    public function attributes(): array
    {
        return ['adresse_ip' => 'adresse IP', 'zabbix_hostid' => 'identifiant d\'hôte Zabbix'];
    }
}
