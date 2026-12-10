<?php

namespace App\Policies;

use App\Enums\Ability;
use App\Models\Service;
use App\Models\Utilisateur;

/** Vue publique « Mes demandes » (§ 8.3) : un service, pour sa propre source. */
class DemandeurPolicy
{
    public function voirDemandes(Utilisateur|Service $acteur, string $source): bool
    {
        return $acteur instanceof Service
            && $acteur->tokenCan(Ability::TicketsReadOwn->value)
            && $acteur->source === $source;
    }
}
