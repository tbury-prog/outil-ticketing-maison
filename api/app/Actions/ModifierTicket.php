<?php

namespace App\Actions;

use App\Enums\PrioriteTicket;
use App\Enums\StatutTicket;
use App\Enums\TypeTicket;
use App\Models\Application;
use App\Models\Ticket;
use App\Services\JournalHistorique;
use App\Services\TransitionStatut;
use App\Support\Acteur;
use BackedEnum;
use Illuminate\Support\Facades\DB;

/**
 * Modifie un ou plusieurs champs d'un ticket. Chaque champ réellement modifié
 * produit une ligne d'historique avec des valeurs lisibles (§ 6.5).
 */
class ModifierTicket
{
    /** Champs modifiables directement, tels que nommés dans l'API. */
    private const CHAMPS_SIMPLES = ['titre', 'description', 'estimation_heures', 'categorie_id', 'assigne_id'];

    public function __construct(
        private JournalHistorique $journal,
        private TransitionStatut $transition,
    ) {}

    /**
     * @param  array<string, mixed>  $donnees  données déjà validées ; « application » est un modèle Application
     */
    public function executer(Ticket $ticket, array $donnees, Acteur $acteur): Ticket
    {
        return DB::transaction(function () use ($ticket, $donnees, $acteur) {
            $avant = $this->valeursLisibles($ticket);
            $ancienStatut = $ticket->statut;

            foreach (self::CHAMPS_SIMPLES as $champ) {
                if (array_key_exists($champ, $donnees)) {
                    $ticket->{$champ} = $donnees[$champ];
                }
            }
            if (isset($donnees['type'])) {
                $ticket->type = TypeTicket::from($donnees['type']);
            }
            if (isset($donnees['priorite'])) {
                $ticket->priorite = PrioriteTicket::from($donnees['priorite']);
            }
            if (isset($donnees['application'])) {
                /** @var Application $application */
                $application = $donnees['application'];
                // Le ticket garde sa référence s'il change d'application (§ 6.3).
                $ticket->application_id = $application->id;
            }
            if (isset($donnees['statut'])) {
                $this->transition->appliquer($ticket, StatutTicket::from($donnees['statut']));
            }

            if (! $ticket->isDirty()) {
                return $ticket;
            }

            $ticket->save();
            $ticket->unsetRelations();

            $this->journal->modifications($ticket, $acteur, $this->differences($avant, $this->valeursLisibles($ticket)));
            $this->transition->finaliser($ticket, $ancienStatut, $donnees['commentaire_refus'] ?? null, $acteur);

            return $ticket;
        });
    }

    /**
     * Valeurs des champs historisés, telles qu'on veut les relire dans
     * l'historique (code d'application, nom de l'assigné…). La position dans
     * le Kanban et termine_le (déduit du statut) ne sont pas historisés.
     *
     * @return array<string, ?string>
     */
    public function valeursLisibles(Ticket $ticket): array
    {
        $ticket->loadMissing(['application', 'categorie.parent', 'assigne']);

        return [
            'titre' => $ticket->titre,
            'description' => $ticket->description,
            'type' => $this->texte($ticket->type),
            'priorite' => $this->texte($ticket->priorite),
            'estimation_heures' => $ticket->estimation_heures,
            'statut' => $this->texte($ticket->statut),
            'application' => $ticket->application?->code,
            'categorie' => $ticket->categorie?->cheminComplet(),
            'assigne' => $ticket->assigne?->nom,
        ];
    }

    /**
     * @param  array<string, ?string>  $avant
     * @param  array<string, ?string>  $apres
     * @return array<string, array{0: ?string, 1: ?string}>
     */
    private function differences(array $avant, array $apres): array
    {
        $differences = [];
        foreach ($apres as $champ => $valeur) {
            if ($avant[$champ] !== $valeur) {
                $differences[$champ] = [$avant[$champ], $valeur];
            }
        }

        return $differences;
    }

    private function texte(?BackedEnum $valeur): ?string
    {
        return $valeur === null ? null : (string) $valeur->value;
    }
}
