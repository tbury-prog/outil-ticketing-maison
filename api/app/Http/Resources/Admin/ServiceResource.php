<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Iso;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Service */
class ServiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'source' => $this->source,
            'application_defaut' => $this->applicationDefaut?->code,
            'actif' => $this->actif,
            'nombre_jetons' => $this->whenCounted('tokens'),
            'created_at' => Iso::date($this->created_at),
        ];
    }
}
