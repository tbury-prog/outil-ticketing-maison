<?php

namespace App\Services;

use App\Actions\AjouterCommentaire;
use App\Enums\StatutTicket;
use App\Enums\Visibilite;
use App\Events\StatutChange;
use App\Models\Ticket;
use App\Support\Acteur;
use Illuminate\Validation\ValidationException;

/**
 * Règles d'un changement de statut (§ 6.1), communes à la création, à la
 * modification et au déplacement dans le Kanban.
 */
class TransitionStatut
{
    public function __construct(private AjouterCommentaire $ajouterCommentaire) {}

    /**
     * Applique le nouveau statut sur le ticket (non encore enregistré) :
     * date de fin et position en bas de la nouvelle colonne.
     */
    public function appliquer(Ticket $ticket, StatutTicket $nouveau): void
    {
        $ancien = $ticket->statut;
        if ($ancien === $nouveau) {
            return;
        }

        $ticket->statut = $nouveau;
        // Passage à fait ou refuse : termine_le = maintenant. Réouverture : null.
        $ticket->termine_le = $nouveau->estFerme() ? now() : null;
        $ticket->position = $this->positionEnFinDeColonne($nouveau);
    }

    /**
     * À appeler une fois le ticket enregistré : commentaire de refus public
     * obligatoire, puis événement StatutChange (sauf à la création).
     */
    public function finaliser(Ticket $ticket, ?StatutTicket $ancien, ?string $commentaireRefus, Acteur $acteur): void
    {
        if ($ancien === $ticket->statut) {
            return;
        }

        if ($ticket->statut === StatutTicket::Refuse) {
            self::exigerCommentaireRefus($commentaireRefus);
            $this->ajouterCommentaire->executer($ticket, $commentaireRefus, Visibilite::Publique, $acteur);
        }

        if ($ancien !== null) {
            StatutChange::dispatch($ticket, $ancien, $ticket->statut);
        }
    }

    /** Un passage à « refuse » exige un commentaire public (§ 6.1). */
    public static function exigerCommentaireRefus(?string $commentaireRefus): void
    {
        if ($commentaireRefus === null || trim($commentaireRefus) === '') {
            throw ValidationException::withMessages([
                'commentaire_refus' => 'Un commentaire public expliquant le refus est obligatoire.',
            ]);
        }
    }

    private function positionEnFinDeColonne(StatutTicket $statut): int
    {
        $max = Ticket::query()->where('statut', $statut)->max('position');

        return $max === null ? 0 : $max + 1;
    }
}
