<?php

namespace App\Actions;

use App\Models\Commentaire;
use App\Services\JournalHistorique;
use App\Support\Acteur;
use Illuminate\Support\Facades\DB;

/** Suppression (logique) d'un commentaire par un admin, historisée (§ 6.6). */
class SupprimerCommentaire
{
    public function __construct(private JournalHistorique $journal) {}

    public function executer(Commentaire $commentaire, Acteur $acteur): void
    {
        DB::transaction(function () use ($commentaire, $acteur) {
            $this->journal->suppressionCommentaire($commentaire->ticket, $acteur, $commentaire);
            $commentaire->delete();
        });
    }
}
