<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketPublicCollection;
use App\Http\Resources\TicketPublicResource;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * « Mes demandes » : vue publique des tickets d'un demandeur, pour le service
 * de la même source (§ 8.3 et § 8.4).
 */
class DemandeurController extends Controller
{
    /** Demandes d'un demandeur, de la plus récente à la plus ancienne. */
    public function index(Request $request, string $source, string $externalId): TicketPublicCollection
    {
        Gate::authorize('voir-demandes', $source);
        $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.config('tickets.pagination.maximum')],
        ]);

        $tickets = $this->requete($source, $externalId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', config('tickets.pagination.par_defaut')));

        return new TicketPublicCollection($tickets);
    }

    /** Détail public d'une demande. */
    public function show(string $source, string $externalId, string $ref): TicketPublicResource
    {
        Gate::authorize('voir-demandes', $source);

        $ticket = $this->requete($source, $externalId)->where('reference', $ref)->firstOrFail();
        $resource = new TicketPublicResource($ticket);
        $resource->avecDescription = true;

        return $resource;
    }

    /** @return Builder<Ticket> */
    private function requete(string $source, string $externalId): Builder
    {
        return Ticket::query()
            ->where('source', $source)
            ->where('demandeur_externe_id', $externalId)
            ->with('commentairesPublics');
    }
}
