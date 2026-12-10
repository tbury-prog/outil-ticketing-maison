<?php

namespace App\Actions;

use App\Enums\PrioriteTicket;
use App\Enums\StatutTicket;
use App\Enums\TypeTicket;
use App\Events\TicketCree;
use App\Models\Application;
use App\Models\Ticket;
use App\Services\GenerateurReference;
use App\Services\JournalHistorique;
use App\Services\TransitionStatut;
use App\Support\Acteur;
use Illuminate\Support\Facades\DB;

class CreerTicket
{
    public function __construct(
        private GenerateurReference $generateur,
        private JournalHistorique $journal,
        private TransitionStatut $transition,
    ) {}

    /**
     * @param  array{application: Application, titre: string, type: string, description?: ?string,
     *     priorite?: ?string, categorie_id?: ?int, estimation_heures?: float|string|null, statut?: ?string,
     *     assigne_id?: ?int, demandeur?: array{id?: ?string, nom?: ?string, email?: ?string},
     *     commentaire_refus?: ?string}  $donnees  données déjà validées
     */
    public function executer(array $donnees, Acteur $acteur): Ticket
    {
        return DB::transaction(function () use ($donnees, $acteur) {
            $application = $donnees['application'];
            $ticket = new Ticket;

            $ticket->forceFill([
                'reference' => $this->generateur->attribuer($application),
                'application_id' => $application->id,
                'categorie_id' => $donnees['categorie_id'] ?? null,
                'titre' => $donnees['titre'],
                'description' => $donnees['description'] ?? null,
                'type' => TypeTicket::from($donnees['type']),
                'priorite' => PrioriteTicket::from($donnees['priorite'] ?? PrioriteTicket::Normale->value),
                'createur_type' => $acteur->type,
                'createur_id' => $acteur->id,
                'demandeur_nom' => $donnees['demandeur']['nom'] ?? null,
                'demandeur_email' => $donnees['demandeur']['email'] ?? null,
            ]);

            if ($acteur->estService()) {
                // Un ticket créé par un service arrive toujours en « a_trier » (§ 6.1).
                $statut = StatutTicket::ATrier;
                $ticket->forceFill([
                    'source' => $acteur->service->source,
                    'demandeur_externe_id' => $donnees['demandeur']['id'] ?? null,
                ]);
            } else {
                $statut = StatutTicket::from($donnees['statut'] ?? StatutTicket::AFaire->value);
                $ticket->forceFill([
                    'estimation_heures' => $donnees['estimation_heures'] ?? null,
                    'assigne_id' => $donnees['assigne_id'] ?? null,
                ]);
            }

            if ($statut === StatutTicket::Refuse) {
                TransitionStatut::exigerCommentaireRefus($donnees['commentaire_refus'] ?? null);
            }
            $this->transition->appliquer($ticket, $statut);
            $ticket->save();

            $this->journal->creation($ticket, $acteur);
            $this->transition->finaliser($ticket, null, $donnees['commentaire_refus'] ?? null, $acteur);

            TicketCree::dispatch($ticket);

            return $ticket;
        });
    }
}
