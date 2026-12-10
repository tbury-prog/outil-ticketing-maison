<?php

namespace App\Actions;

use App\Enums\Visibilite;
use App\Events\CommentairePublicAjoute;
use App\Models\Commentaire;
use App\Models\Ticket;
use App\Services\JournalHistorique;
use App\Support\Acteur;
use Illuminate\Support\Facades\DB;

class AjouterCommentaire
{
    public function __construct(private JournalHistorique $journal) {}

    /**
     * @param  string|null  $auteurNom  nom du demandeur, transmis par un service (facultatif)
     */
    public function executer(Ticket $ticket, string $texte, Visibilite $visibilite, Acteur $acteur, ?string $auteurNom = null): Commentaire
    {
        if ($acteur->estService()) {
            // Un commentaire ajouté par un service est toujours public : c'est le demandeur qui écrit (§ 6.6).
            $visibilite = Visibilite::Publique;
            $nom = $auteurNom ?: ($ticket->demandeur_nom ?: $acteur->service->nom);
        } else {
            $nom = $acteur->nom;
        }

        return DB::transaction(function () use ($ticket, $texte, $visibilite, $acteur, $nom) {
            $commentaire = new Commentaire([
                ...$acteur->colonnesAuteur(),
                'auteur_nom' => $nom,
                'texte' => $texte,
                'visibilite' => $visibilite,
            ]);
            $commentaire->ticket()->associate($ticket);
            $commentaire->save();

            $this->journal->commentaire($ticket, $acteur, $commentaire);

            if ($commentaire->estPublic()) {
                CommentairePublicAjoute::dispatch($commentaire);
            }

            return $commentaire;
        });
    }
}
