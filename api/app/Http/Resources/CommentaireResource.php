<?php

namespace App\Http\Resources;

use App\Models\Commentaire;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Commentaire, vue équipe. @mixin Commentaire */
class CommentaireResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'auteur' => [
                'type' => $this->auteur_type->value,
                'nom' => $this->auteur_nom,
            ],
            'texte' => $this->texte,
            'visibilite' => $this->visibilite->value,
            'created_at' => Iso::date($this->created_at),
        ];
    }
}
