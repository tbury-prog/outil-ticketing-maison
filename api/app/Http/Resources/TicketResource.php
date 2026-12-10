<?php

namespace App\Http\Resources;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Vue complète d'un ticket (équipe et services « tickets:read »).
 * L'id interne n'est jamais exposé : la référence est l'identifiant (§ 6.3).
 *
 * @mixin Ticket
 */
class TicketResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $categorie = $this->categorie;

        return [
            'reference' => $this->reference,
            'titre' => $this->titre,
            'description' => $this->description,
            'type' => $this->type->value,
            'priorite' => $this->priorite->value,
            'estimation_heures' => $this->estimation_heures === null ? null : (float) $this->estimation_heures,
            'statut' => $this->statut->value,
            'statut_public' => $this->statut->statutPublic()->value,
            'position' => $this->position,
            'application' => [
                'code' => $this->application->code,
                'nom' => $this->application->nom,
            ],
            /** Catégorie (et sa catégorie parente si c'est une sous-catégorie). */
            'categorie' => $categorie === null ? null : [
                'id' => $categorie->id,
                'nom' => $categorie->nom,
                'parent' => $categorie->parent === null ? null : [
                    'id' => $categorie->parent->id,
                    'nom' => $categorie->parent->nom,
                ],
            ],
            'assigne' => $this->assigne === null ? null : [
                'id' => $this->assigne->id,
                'nom' => $this->assigne->nom,
                'initiales' => $this->assigne->initiales,
            ],
            'createur_type' => $this->createur_type->value,
            'source' => $this->source,
            'demandeur' => [
                'id' => $this->demandeur_externe_id,
                'nom' => $this->demandeur_nom,
                'email' => $this->demandeur_email,
            ],
            'termine_le' => Iso::date($this->termine_le),
            'created_at' => Iso::date($this->created_at),
            'updated_at' => Iso::date($this->updated_at),
        ];
    }
}
