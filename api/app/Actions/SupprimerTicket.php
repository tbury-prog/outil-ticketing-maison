<?php

namespace App\Actions;

use App\Models\Ticket;
use App\Services\JournalHistorique;
use App\Support\Acteur;
use Illuminate\Support\Facades\DB;

/** Suppression logique d'un ticket, réservée aux admins (§ 6.7). */
class SupprimerTicket
{
    public function __construct(private JournalHistorique $journal) {}

    public function executer(Ticket $ticket, Acteur $acteur): void
    {
        DB::transaction(function () use ($ticket, $acteur) {
            $this->journal->suppression($ticket, $acteur);
            $ticket->delete();
        });
    }
}
