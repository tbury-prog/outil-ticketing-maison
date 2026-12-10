<?php

namespace App\Http\Requests;

use App\Models\TypeTicket;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création (POST) et modification (PATCH) d'un type de ticket. Le code n'est
 * pas modifiable : il est envoyé par les services (`type` d'un ticket) et
 * figure dans l'historique et les webhooks.
 */
class TypeTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        $type = $this->route('type');

        return $type instanceof TypeTicket
            ? $this->user()->can('update', $type)
            : $this->user()->can('create', TypeTicket::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $creation = $this->isMethod('POST');

        return [
            'code' => $creation
                ? ['required', 'string', 'max:30', 'regex:/^[a-z0-9_]+$/', 'unique:types_ticket,code']
                : ['prohibited'],
            'libelle' => [$creation ? 'required' : 'sometimes', 'string', 'max:100'],
            'couleur' => [$creation ? 'required' : 'sometimes', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'ordre' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Le code ne contient que des minuscules, des chiffres et « _ ».',
            'code.prohibited' => 'Le code d\'un type n\'est pas modifiable.',
            'couleur.regex' => 'La couleur doit être au format #RRGGBB.',
        ];
    }

    /** @return array<string, mixed> */
    public function donnees(): array
    {
        $donnees = $this->validated();
        if (isset($donnees['couleur'])) {
            $donnees['couleur'] = strtoupper($donnees['couleur']);
        }

        return $donnees;
    }
}
