<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Iso;
use App\Jobs\EnvoyerWebhook;
use App\Models\WebhookLivraison;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ligne du journal des livraisons. « etat » : livree, en_attente (envoi ou
 * nouvelle tentative prévue) ou echec (tentatives épuisées, ou webhook désactivé).
 *
 * @mixin WebhookLivraison
 */
class LivraisonResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'evenement' => $this->evenement,
            'etat' => $this->etat(),
            'statut_http' => $this->statut_http,
            'tentatives' => $this->tentatives,
            'livre_le' => Iso::date($this->livre_le),
            'derniere_erreur' => $this->derniere_erreur,
            'payload' => $this->payload,
            'created_at' => Iso::date($this->created_at),
            'updated_at' => Iso::date($this->updated_at),
        ];
    }

    private function etat(): string
    {
        if ($this->estLivree()) {
            return 'livree';
        }
        $abandonnee = $this->tentatives >= count(EnvoyerWebhook::DELAIS) + 1
            || ($this->derniere_erreur !== null && ! $this->webhook->actif);

        return $abandonnee ? 'echec' : 'en_attente';
    }
}
