<?php

namespace App\Http\Controllers\Api;

use App\Actions\CreerTicket;
use App\Actions\DeplacerTicket;
use App\Actions\ModifierTicket;
use App\Actions\SupprimerTicket;
use App\Enums\StatutTicket;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreerTicketRequest;
use App\Http\Requests\DeplacerTicketRequest;
use App\Http\Requests\ListerTicketsRequest;
use App\Http\Requests\ModifierTicketRequest;
use App\Http\Resources\TicketCollection;
use App\Http\Resources\TicketCreeResource;
use App\Http\Resources\TicketResource;
use App\Models\Service;
use App\Models\Ticket;
use App\Services\FiltreTickets;
use App\Support\Acteur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TicketController extends Controller
{
    private const RELATIONS = ['application', 'categorie.parent', 'assigne'];

    /**
     * Liste des tickets.
     *
     * Filtres : application, statut (multiple), type, priorite, assigne (id ou « aucun »),
     * categorie (inclut les sous-catégories), q, ouverts=1, termine_depuis=AAAA-MM-JJ.
     * Tri : sort=-created_at,priorite… (aussi application, categorie, assigne, demandeur, reference).
     * meta.estimation_heures : somme des estimations de tous les tickets filtrés (pas seulement de la page).
     */
    public function index(ListerTicketsRequest $request, FiltreTickets $filtre): TicketCollection
    {
        $requete = $filtre->requete($request->validated());
        $estimation = (float) (clone $requete)->reorder()->sum('estimation_heures');

        $tickets = $requete
            ->with(self::RELATIONS)
            ->paginate($request->integer('per_page', config('tickets.pagination.par_defaut')));

        return (new TicketCollection($tickets))
            ->additional(['meta' => ['estimation_heures' => round($estimation, 1)]]);
    }

    /**
     * Créer un ticket.
     *
     * Un ticket créé par un service arrive toujours en « a_trier », avec la source du service.
     */
    public function store(CreerTicketRequest $request, CreerTicket $creer): JsonResponse
    {
        $ticket = $creer->executer($request->donnees(), Acteur::depuis($request->user()));
        $ticket->load(self::RELATIONS);

        $resource = $request->user() instanceof Service
            ? new TicketCreeResource($ticket)
            : new TicketResource($ticket);

        return $resource->response()->setStatusCode(201);
    }

    /** Détail d'un ticket. */
    public function show(Request $request, Ticket $ticket): TicketResource
    {
        Gate::authorize('view', $ticket);

        return new TicketResource($ticket->load(self::RELATIONS));
    }

    /**
     * Modifier un ou plusieurs champs.
     *
     * Chaque champ modifié est historisé. « commentaire_refus » est obligatoire pour passer en « refuse ».
     */
    public function update(ModifierTicketRequest $request, Ticket $ticket, ModifierTicket $modifier): TicketResource
    {
        $ticket = $modifier->executer($ticket, $request->donnees(), Acteur::depuis($request->user()));

        return new TicketResource($ticket->load(self::RELATIONS));
    }

    /**
     * Déplacer un ticket dans le Kanban.
     *
     * « position » est la position que prend le ticket dans la colonne du statut cible :
     * les tickets de cette colonne à cette position ou au-delà sont décalés d'un cran.
     */
    public function position(DeplacerTicketRequest $request, Ticket $ticket, DeplacerTicket $deplacer): TicketResource
    {
        $ticket = $deplacer->executer(
            $ticket,
            StatutTicket::from($request->validated('statut')),
            (int) $request->validated('position'),
            $request->validated('commentaire_refus'),
            Acteur::depuis($request->user()),
        );

        return new TicketResource($ticket->load(self::RELATIONS));
    }

    /** Supprimer un ticket (suppression logique, admin). */
    public function destroy(Request $request, Ticket $ticket, SupprimerTicket $supprimer): Response
    {
        Gate::authorize('delete', $ticket);
        $supprimer->executer($ticket, Acteur::depuis($request->user()));

        return response()->noContent();
    }
}
