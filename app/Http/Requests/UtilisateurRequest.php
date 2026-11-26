<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UtilisateurRequest extends FormRequest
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
        $utilisateur = $this->route('utilisateur');

        return [
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users')->ignore($utilisateur)],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_LECTEUR])],
            'actif' => ['boolean'],
            // Obligatoire à la création, facultatif ensuite (vide = inchangé)
            'password' => [$utilisateur ? 'nullable' : 'required', 'confirmed', Password::min(10)->letters()->numbers()],
        ];
    }

    /** Un administrateur ne peut pas se retirer ses propres droits : l'équipe garderait au moins un admin. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $cible = $this->route('utilisateur');

                if ($cible?->is($this->user())) {
                    if ($this->input('role') !== User::ROLE_ADMIN) {
                        $validator->errors()->add('role', 'Vous ne pouvez pas retirer vos propres droits d\'administration.');
                    }
                    if (! $this->boolean('actif')) {
                        $validator->errors()->add('actif', 'Vous ne pouvez pas désactiver votre propre compte.');
                    }
                }
            },
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nom', 'role' => 'rôle', 'password' => 'mot de passe'];
    }
}
