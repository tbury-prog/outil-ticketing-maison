<?php

namespace App\Services;

use App\Enums\EvenementWebhook;
use App\Enums\StatutTicket;
use App\Enums\TypeActeur;
use App\Http\Resources\Iso;
use App\Jobs\EnvoyerWebhook;
use App\Models\Commentaire;
use App\Models\Ticket;
use App\Models\Webhook;
use App\Models\WebhookLivraison;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Prépare les envois de webhooks (§ 9) : choisit les webhooks concernés,
 * journalise chaque envoi dans webhook_livraisons et le confie à la file
 * d'attente (EnvoyerWebhook).
 */
class DiffuseurWebhooks
{
    public function ticketCree(Ticket $ticket): void
    {
        $this->diffuser(EvenementWebhook::TicketCree, $ticket, $this->ticket($ticket) + [
            'application' => $ticket->application->code,
            'titre' => $ticket->titre,
            'type' => $ticket->type->value,
            'created_at' => Iso::date($ticket->created_at),
        ]);
    }

    public function statutChange(Ticket $ticket, StatutTicket $ancien): void
    {
        $this->diffuser(EvenementWebhook::StatutChange, $ticket, $this->ticket($ticket) + [
            'ancien_statut' => $ancien->value,
            'ancien_statut_public' => $ancien->statutPublic()->value,
        ]);
    }

    public function commentairePublicAjoute(Commentaire $commentaire): void
    {
        $ticket = $commentaire->ticket;
        $this->diffuser(EvenementWebhook::CommentairePublicAjoute, $ticket, $this->ticket($ticket) + [
            'commentaire' => [
                'id' => $commentaire->id,
                // Comme dans la vue publique : l'équipe signe « Équipe ».
                'auteur' => $commentaire->auteur_type === TypeActeur::Service ? $commentaire->auteur_nom : 'Équipe',
                'texte' => $commentaire->texte,
                'created_at' => Iso::date($commentaire->created_at),
            ],
        ]);
    }

    /** Renvoie la même charge utile, dans une nouvelle livraison (bouton « Renvoyer »). */
    public function renvoyer(WebhookLivraison $livraison): WebhookLivraison
    {
        $copie = $livraison->webhook->livraisons()->create([
            'evenement' => $livraison->evenement,
            'payload' => $livraison->payload,
        ]);
        EnvoyerWebhook::dispatch($copie->id);

        return $copie;
    }

    /** @return array<string, mixed> champs communs à tous les événements */
    private function ticket(Ticket $ticket): array
    {
        return [
            'reference' => $ticket->reference,
            'source' => $ticket->source,
            'demandeur_externe_id' => $ticket->demandeur_externe_id,
            'statut' => $ticket->statut->value,
            'statut_public' => $ticket->statut->statutPublic()->value,
        ];
    }

    /** @param array<string, mixed> $donnees */
    private function diffuser(EvenementWebhook $evenement, Ticket $ticket, array $donnees): void
    {
        $payload = ['evenement' => $evenement->value, 'date' => Iso::date(now()), 'data' => $donnees];

        $this->destinataires($ticket)
            ->filter(fn (Webhook $webhook) => $webhook->ecoute($evenement))
            ->each(function (Webhook $webhook) use ($evenement, $payload) {
                $livraison = $webhook->livraisons()->create(['evenement' => $evenement->value, 'payload' => $payload]);
                EnvoyerWebhook::dispatch($livraison->id);
            });
    }

    /**
     * Webhooks actifs sans service, et ceux d'un service actif dont la source
     * est celle du ticket.
     *
     * @return Collection<int, Webhook>
     */
    private function destinataires(Ticket $ticket)
    {
        return Webhook::query()
            ->where('actif', true)
            ->where(fn (Builder $q) => $q
                ->whereNull('service_id')
                ->when($ticket->source !== null, fn (Builder $q) => $q->orWhereHas(
                    'service',
                    fn (Builder $s) => $s->where('source', $ticket->source)->where('actif', true),
                )))
            ->get();
    }
}
