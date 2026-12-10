<?php

namespace App\Http\Resources;

use App\Models\TypeTicket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TypeTicket */
class TypeTicketResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'libelle' => $this->libelle,
            /** Couleur du badge et des graphiques, au format #RRGGBB. */
            'couleur' => $this->couleur,
            'ordre' => $this->ordre,
            'active' => $this->active,
        ];
    }
}
