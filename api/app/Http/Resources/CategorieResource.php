<?php

namespace App\Http\Resources;

use App\Models\Categorie;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Categorie */
class CategorieResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'parent_id' => $this->parent_id,
            'ordre' => $this->ordre,
            'active' => $this->active,
            'sous_categories' => CategorieResource::collection($this->whenLoaded('enfants')),
        ];
    }
}
