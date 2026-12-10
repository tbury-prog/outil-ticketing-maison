<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\Utilisateur;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Création (POST) et modification (PATCH) d'un compte de l'équipe (admin). */
class UtilisateurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('administrer');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $creation = $this->isMethod('post');
        /** @var Utilisateur|null $cible */
        $cible = $this->route('utilisateur');

        return [
            'nom' => [$creation ? 'required' : 'sometimes', 'string', 'max:100'],
            'initiales' => ['sometimes', 'nullable', 'string', 'max:3'],
            'email' => [
                $creation ? 'required' : 'sometimes', 'string', 'email', 'max:255',
                Rule::unique('utilisateurs', 'email')->ignore($cible?->id),
            ],
            'role' => [$creation ? 'required' : 'sometimes', Rule::enum(Role::class)],
            'actif' => [$creation ? 'prohibited' : 'sometimes', 'boolean'],
        ];
    }
}
