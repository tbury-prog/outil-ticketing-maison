<?php

namespace App\Http\Requests;

use App\Models\Utilisateur;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** Changement de son propre mot de passe (membre de l'équipe). */
class ChangerMotDePasseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof Utilisateur;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'mot_de_passe_actuel' => ['required', 'string', 'current_password:web'],
            'mot_de_passe' => ['required', 'string', 'confirmed', 'different:mot_de_passe_actuel', Password::min(12)],
        ];
    }
}
