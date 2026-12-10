<?php

namespace App\Listeners;

use App\Events\CommentairePublicAjoute;
use App\Events\StatutChange;
use App\Events\TicketCree;
use App\Services\DiffuseurWebhooks;

/**
 * Relie les événements métier aux webhooks (§ 9). Les événements sont émis
 * après la validation de la transaction (ShouldDispatchAfterCommit).
 */
class EnvoyerWebhooks
{
    public function __construct(private DiffuseurWebhooks $diffuseur) {}

    public function handle(TicketCree|StatutChange|CommentairePublicAjoute $evenement): void
    {
        match (true) {
            $evenement instanceof TicketCree => $this->diffuseur->ticketCree($evenement->ticket),
            $evenement instanceof StatutChange => $this->diffuseur->statutChange($evenement->ticket, $evenement->ancienStatut),
            $evenement instanceof CommentairePublicAjoute => $this->diffuseur->commentairePublicAjoute($evenement->commentaire),
        };
    }
}
