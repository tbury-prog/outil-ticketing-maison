<?php

namespace App\Events;

use App\Models\Commentaire;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Un commentaire public a été ajouté (webhook « commentaire.public_ajoute », lot 4). */
class CommentairePublicAjoute implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public Commentaire $commentaire) {}
}
