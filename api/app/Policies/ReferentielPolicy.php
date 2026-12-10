<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\Utilisateur;

/**
 * Référentiels (applications et catégories) : lecture pour l'équipe et les
 * services, gestion pour les admins.
 */
class ReferentielPolicy
{
    public function viewAny(Utilisateur|Service $acteur): bool
    {
        return true;
    }

    public function create(Utilisateur|Service $acteur): bool
    {
        return $acteur instanceof Utilisateur && $acteur->estAdmin();
    }

    public function update(Utilisateur|Service $acteur, mixed $referentiel = null): bool
    {
        return $this->create($acteur);
    }

    public function delete(Utilisateur|Service $acteur, mixed $referentiel = null): bool
    {
        return $this->create($acteur);
    }
}
