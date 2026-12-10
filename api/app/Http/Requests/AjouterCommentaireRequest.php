<?php

namespace App\Http\Requests;

use App\Enums\Visibilite;
use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /tickets/{ref}/commentaires */
class AjouterCommentaireRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('comment', $this->ticket());
    }

    public function ticket(): Ticket
    {
        return $this->route('ticket');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'texte' => ['required', 'string', 'max:10000'],
            // Interne par défaut. Ignorée pour un service (toujours publique).
            'visibilite' => ['nullable', Rule::enum(Visibilite::class)],
            // Nom du demandeur qui écrit (services uniquement ; ignoré pour l'équipe).
            'auteur_nom' => ['nullable', 'string', 'max:150'],
        ];
    }
}
