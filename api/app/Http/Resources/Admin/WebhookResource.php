<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Iso;
use App\Models\Webhook;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Webhook, sans son secret (renvoyé une seule fois, à la création et à la
 * régénération).
 *
 * @mixin Webhook
 */
class WebhookResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'service' => $this->service ? [
                'id' => $this->service->id,
                'nom' => $this->service->nom,
                'source' => $this->service->source,
            ] : null,
            'url' => $this->url,
            'evenements' => $this->evenements,
            'actif' => $this->actif,
            'derniere_livraison' => $this->whenLoaded('derniereLivraison', fn () => $this->derniereLivraison
                ? new LivraisonResource($this->derniereLivraison->setRelation('webhook', $this->resource))
                : null),
            'created_at' => Iso::date($this->created_at),
        ];
    }
}
