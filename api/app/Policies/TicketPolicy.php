<?php

namespace App\Policies;

use App\Enums\Ability;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\Utilisateur;

/**
 * Droits sur les tickets (§ 4 et § 8.2). Un utilisateur est jugé sur son rôle,
 * un service sur les abilities de sa clé d'API.
 */
class TicketPolicy
{
    /** GET /tickets : l'équipe, ou un service avec « tickets:read ». */
    public function viewAny(Utilisateur|Service $acteur): bool
    {
        return $acteur instanceof Utilisateur || $acteur->tokenCan(Ability::TicketsRead->value);
    }

    public function view(Utilisateur|Service $acteur, Ticket $ticket): bool
    {
        return $this->viewAny($acteur);
    }

    /** Export Excel (§ 11) et statistiques (§ 10) : toute l'équipe, lecteur compris. */
    public function export(Utilisateur|Service $acteur): bool
    {
        return $acteur instanceof Utilisateur;
    }

    public function viewStats(Utilisateur|Service $acteur): bool
    {
        return $acteur instanceof Utilisateur;
    }

    public function create(Utilisateur|Service $acteur): bool
    {
        if ($acteur instanceof Utilisateur) {
            return ! $acteur->estLecteur();
        }

        return $acteur->tokenCan(Ability::TicketsCreate->value);
    }

    /** Modification et déplacement : l'équipe, sauf le lecteur. */
    public function update(Utilisateur|Service $acteur, Ticket $ticket): bool
    {
        return $acteur instanceof Utilisateur && ! $acteur->estLecteur();
    }

    public function delete(Utilisateur|Service $acteur, Ticket $ticket): bool
    {
        return $acteur instanceof Utilisateur && $acteur->estAdmin();
    }

    /** Commentaires (tous) et historique : l'équipe uniquement. */
    public function viewInterne(Utilisateur|Service $acteur, Ticket $ticket): bool
    {
        return $acteur instanceof Utilisateur;
    }

    /** Ajouter un commentaire : l'équipe sauf le lecteur, ou un service sur un ticket de sa source. */
    public function comment(Utilisateur|Service $acteur, Ticket $ticket): bool
    {
        if ($acteur instanceof Utilisateur) {
            return ! $acteur->estLecteur();
        }

        return $acteur->tokenCan(Ability::CommentsCreate->value)
            && $ticket->source !== null
            && $ticket->source === $acteur->source;
    }
}
