<?php

namespace App\Actions;

use App\Enums\StatutTicket;
use App\Models\Ticket;
use App\Services\JournalHistorique;
use App\Services\TransitionStatut;
use App\Support\Acteur;
use Illuminate\Support\Facades\DB;

/**
 * Déplacement d'une carte dans le Kanban (PATCH /tickets/{ref}/position).
 *
 * « position » est la valeur de position que prend le ticket dans la colonne
 * cible : les tickets de cette colonne dont la position est supérieure ou
 * égale sont décalés d'un cran vers le bas. Pour déposer une carte devant une
 * autre, le front envoie la position de cette autre carte ; pour la déposer
 * en bas, la position de la dernière carte + 1. Ce fonctionnement reste juste
 * même quand le Kanban est filtré (cartes masquées).
 */
class DeplacerTicket
{
    public function __construct(
        private JournalHistorique $journal,
        private TransitionStatut $transition,
    ) {}

    public function executer(Ticket $ticket, StatutTicket $statut, int $position, ?string $commentaireRefus, Acteur $acteur): Ticket
    {
        return DB::transaction(function () use ($ticket, $statut, $position, $commentaireRefus, $acteur) {
            $ancienStatut = $ticket->statut;

            if ($ancienStatut === $statut && $ticket->position === $position) {
                return $ticket;
            }

            $this->transition->appliquer($ticket, $statut);

            // Requête directe : décaler les voisins ne doit pas toucher leur updated_at.
            DB::table('tickets')
                ->where('statut', $statut->value)
                ->where('position', '>=', $position)
                ->where('id', '!=', $ticket->id)
                ->increment('position');

            $ticket->position = $position;
            $ticket->save();

            if ($ancienStatut !== $statut) {
                $this->journal->modifications($ticket, $acteur, [
                    'statut' => [$ancienStatut->value, $statut->value],
                ]);
            }
            $this->transition->finaliser($ticket, $ancienStatut, $commentaireRefus, $acteur);

            return $ticket;
        });
    }
}
