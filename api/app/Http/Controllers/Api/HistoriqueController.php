<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\HistoriqueResource;
use App\Models\Ticket;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class HistoriqueController extends Controller
{
    /** Historique d'un ticket, du plus récent au plus ancien. */
    public function index(Ticket $ticket): AnonymousResourceCollection
    {
        Gate::authorize('viewInterne', $ticket);

        return HistoriqueResource::collection(
            $ticket->historique()->orderByDesc('created_at')->orderByDesc('id')->get()
        );
    }
}
