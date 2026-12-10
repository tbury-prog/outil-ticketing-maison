<?php

namespace App\Http\Resources;

use App\Enums\TypeActeur;
use App\Models\Commentaire;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Vue publique d'une demande (§ 8.4). N'expose jamais : les commentaires
 * internes, l'assigné, l'estimation, la priorité interne ni l'historique.
 *
 * @mixin Ticket
 */
class TicketPublicResource extends JsonResource
{
    /** Ajoute la description (détail d'une demande). */
    public bool $avecDescription = false;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $statutPublic = $this->statut->statutPublic();

        return [
            'reference' => $this->reference,
            'titre' => $this->titre,
            'description' => $this->when($this->avecDescription, $this->description),
            'type' => $this->type->value,
            'statut_public' => $statutPublic->value,
            'etape' => $statutPublic->etape(),
            'created_at' => Iso::date($this->created_at),
            'commentaires_publics' => $this->commentairesPublics->map(fn (Commentaire $c) => [
                // Les membres de l'équipe apparaissent sous le nom « Équipe ».
                'auteur' => $c->auteur_type === TypeActeur::Service ? $c->auteur_nom : 'Équipe',
                'texte' => $c->texte,
                'created_at' => Iso::date($c->created_at),
            ])->values(),
        ];
    }
}
