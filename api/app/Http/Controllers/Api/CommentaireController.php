<?php

namespace App\Http\Controllers\Api;

use App\Actions\AjouterCommentaire;
use App\Actions\SupprimerCommentaire;
use App\Enums\Visibilite;
use App\Http\Controllers\Controller;
use App\Http\Requests\AjouterCommentaireRequest;
use App\Http\Resources\CommentaireResource;
use App\Models\Commentaire;
use App\Models\Ticket;
use App\Support\Acteur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CommentaireController extends Controller
{
    /** Tous les commentaires d'un ticket (internes et publics), du plus ancien au plus récent. */
    public function index(Request $request, Ticket $ticket): AnonymousResourceCollection
    {
        Gate::authorize('viewInterne', $ticket);

        return CommentaireResource::collection($ticket->commentaires()->get());
    }

    /**
     * Ajouter un commentaire.
     *
     * Interne par défaut. Un commentaire ajouté par un service est toujours public ;
     * le service peut indiquer le nom du demandeur dans « auteur_nom ».
     */
    public function store(AjouterCommentaireRequest $request, Ticket $ticket, AjouterCommentaire $ajouter): JsonResponse
    {
        $commentaire = $ajouter->executer(
            $ticket,
            $request->validated('texte'),
            Visibilite::from($request->validated('visibilite') ?? Visibilite::Interne->value),
            Acteur::depuis($request->user()),
            $request->validated('auteur_nom'),
        );

        return (new CommentaireResource($commentaire))->response()->setStatusCode(201);
    }

    /** Supprimer un commentaire (admin). La suppression est historisée. */
    public function destroy(Request $request, Ticket $ticket, Commentaire $commentaire, SupprimerCommentaire $supprimer): Response
    {
        Gate::authorize('delete', $commentaire);
        $commentaire->setRelation('ticket', $ticket);
        $supprimer->executer($commentaire, Acteur::depuis($request->user()));

        return response()->noContent();
    }
}
