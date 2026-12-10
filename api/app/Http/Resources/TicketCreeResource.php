<?php

namespace App\Http\Resources;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Réponse à un service qui crée un ticket (§ 8.4) : il n'a pas forcément le
 * droit de lire la vue complète.
 *
 * @mixin Ticket
 */
class TicketCreeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->reference,
            'statut' => $this->statut->value,
            'statut_public' => $this->statut->statutPublic()->value,
            'created_at' => Iso::date($this->created_at),
        ];
    }
}
