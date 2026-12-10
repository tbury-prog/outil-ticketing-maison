<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\Utilisateur;

/**
 * Routes /admin/* (§ 8.3 et § 12.7) : utilisateurs, services et jetons,
 * webhooks. Réservées aux admins de l'équipe ; jamais aux services.
 */
class AdministrationPolicy
{
    public function administrer(Utilisateur|Service $acteur): bool
    {
        return $acteur instanceof Utilisateur && $acteur->estAdmin();
    }
}
