<?php

namespace App\Services;

use App\Models\Commentaire;
use App\Models\Historique;
use App\Models\Ticket;
use App\Support\Acteur;

/**
 * Point d'entrée unique pour écrire l'historique des tickets (§ 6.5).
 * Les actions métier l'appellent ; les contrôleurs, jamais.
 */
class JournalHistorique
{
    public function creation(Ticket $ticket, Acteur $acteur): void
    {
        $this->ecrire($ticket, $acteur, 'creation', null, null, $ticket->reference);
    }

    /**
     * @param  array<string, array{0: ?string, 1: ?string}>  $changements  champ => [ancienne, nouvelle]
     */
    public function modifications(Ticket $ticket, Acteur $acteur, array $changements): void
    {
        foreach ($changements as $champ => [$ancienne, $nouvelle]) {
            $this->ecrire($ticket, $acteur, 'modification', $champ, $ancienne, $nouvelle);
        }
    }

    public function commentaire(Ticket $ticket, Acteur $acteur, Commentaire $commentaire): void
    {
        $this->ecrire($ticket, $acteur, 'commentaire', 'visibilite', null, $commentaire->visibilite->value);
    }

    public function suppressionCommentaire(Ticket $ticket, Acteur $acteur, Commentaire $commentaire): void
    {
        $this->ecrire($ticket, $acteur, 'suppression_commentaire', 'commentaire', $commentaire->texte, null);
    }

    public function suppression(Ticket $ticket, Acteur $acteur): void
    {
        $this->ecrire($ticket, $acteur, 'suppression', null, null, null);
    }

    private function ecrire(Ticket $ticket, Acteur $acteur, string $action, ?string $champ, ?string $ancienne, ?string $nouvelle): void
    {
        Historique::create([
            'ticket_id' => $ticket->id,
            ...$acteur->colonnesAuteur(),
            'action' => $action,
            'champ' => $champ,
            'ancienne_valeur' => $ancienne,
            'nouvelle_valeur' => $nouvelle,
        ]);
    }
}
