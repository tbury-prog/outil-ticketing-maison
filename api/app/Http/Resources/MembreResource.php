<?php

namespace App\Http\Resources;

use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Membre de l'équipe, vue réduite pour les listes déroulantes. @mixin Utilisateur */
class MembreResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'initiales' => $this->initiales,
        ];
    }
}
