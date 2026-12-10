<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Iso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Clé d'API d'un service. Le jeton en clair n'est jamais relu : il n'est
 * renvoyé qu'à la création.
 *
 * @mixin PersonalAccessToken
 */
class JetonResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->name,
            'abilities' => $this->abilities,
            'derniere_utilisation' => Iso::date($this->last_used_at),
            'created_at' => Iso::date($this->created_at),
        ];
    }
}
