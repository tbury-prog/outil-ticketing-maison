<?php

namespace App\Http\Resources;

use App\Models\Historique;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Historique */
class HistoriqueResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'action' => $this->action,
            'champ' => $this->champ,
            'ancienne_valeur' => $this->ancienne_valeur,
            'nouvelle_valeur' => $this->nouvelle_valeur,
            'auteur' => [
                'type' => $this->auteur_type->value,
                'nom' => $this->auteur_nom,
            ],
            'created_at' => Iso::date($this->created_at),
        ];
    }
}
