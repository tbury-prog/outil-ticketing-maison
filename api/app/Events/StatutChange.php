<?php

namespace App\Events;

use App\Enums\StatutTicket;
use App\Models\Ticket;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Le statut d'un ticket a changé (webhook « ticket.statut_change », lot 4). */
class StatutChange implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public Ticket $ticket,
        public StatutTicket $ancienStatut,
        public StatutTicket $nouveauStatut,
    ) {}
}
