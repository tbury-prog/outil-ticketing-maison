<?php

namespace App\Policies;

use App\Models\Commentaire;
use App\Models\Service;
use App\Models\Utilisateur;

class CommentairePolicy
{
    /** Seul un admin peut supprimer un commentaire (§ 6.6). */
    public function delete(Utilisateur|Service $acteur, Commentaire $commentaire): bool
    {
        return $acteur instanceof Utilisateur && $acteur->estAdmin();
    }
}
