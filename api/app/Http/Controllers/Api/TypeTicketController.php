<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TypeTicketRequest;
use App\Http\Resources\TypeTicketResource;
use App\Models\TypeTicket;
use App\Services\SuppressionReferentiels;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TypeTicketController extends Controller
{
    /** Types de ticket (référentiel), actifs et inactifs, dans l'ordre d'affichage. */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', TypeTicket::class);

        return TypeTicketResource::collection(TypeTicket::orderBy('ordre')->orderBy('libelle')->get());
    }

    /** Créer un type de ticket (admin). */
    public function store(TypeTicketRequest $request): JsonResponse
    {
        $type = TypeTicket::create($request->donnees());

        return (new TypeTicketResource($type->refresh()))->response()->setStatusCode(201);
    }

    /**
     * Modifier un type (admin) : libellé, couleur, ordre, activation. Le code n'est pas modifiable.
     * Un type désactivé n'est plus proposé pour les nouveaux tickets.
     */
    public function update(TypeTicketRequest $request, TypeTicket $type): TypeTicketResource
    {
        $type->update($request->donnees());

        return new TypeTicketResource($type);
    }

    /**
     * Supprimer un type (admin).
     *
     * Seulement s'il n'a jamais servi : aucun ticket (même supprimé) ne l'a, et l'historique ne le cite pas.
     * Sinon 422 : il faut le désactiver (`PATCH` avec `active: false`).
     */
    public function destroy(TypeTicket $type, SuppressionReferentiels $suppression): Response
    {
        Gate::authorize('delete', $type);

        $suppression->type($type);

        return response()->noContent();
    }
}
