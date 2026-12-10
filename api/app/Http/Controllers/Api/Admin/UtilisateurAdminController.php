<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UtilisateurRequest;
use App\Http\Resources\UtilisateurResource;
use App\Models\Utilisateur;
use App\Services\GestionUtilisateurs;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Comptes de l'équipe (admin, § 12.7). */
class UtilisateurAdminController extends Controller
{
    /** Tous les comptes, actifs et désactivés. */
    public function index(): AnonymousResourceCollection
    {
        return UtilisateurResource::collection(Utilisateur::orderByDesc('actif')->orderBy('nom')->get());
    }

    /**
     * Créer un compte.
     *
     * Le mot de passe est généré et renvoyé une seule fois dans « mot_de_passe » : à transmettre à la personne.
     */
    public function store(UtilisateurRequest $request, GestionUtilisateurs $gestion): JsonResponse
    {
        [$utilisateur, $motDePasse] = $gestion->creer($request->validated());

        return (new UtilisateurResource($utilisateur->refresh()))
            ->additional(['mot_de_passe' => $motDePasse])
            ->response()->setStatusCode(201);
    }

    /**
     * Modifier un compte (nom, initiales, e-mail, rôle, actif).
     *
     * Un admin ne peut ni se désactiver ni retirer son propre rôle d'admin, et il reste toujours un admin actif.
     */
    public function update(UtilisateurRequest $request, Utilisateur $utilisateur, GestionUtilisateurs $gestion): UtilisateurResource
    {
        return new UtilisateurResource($gestion->modifier($utilisateur, $request->validated(), $request->user()));
    }

    /** Désactiver un compte (pas de suppression : il signe des commentaires et l'historique). */
    public function destroy(Request $request, Utilisateur $utilisateur, GestionUtilisateurs $gestion): UtilisateurResource
    {
        return new UtilisateurResource($gestion->modifier($utilisateur, ['actif' => false], $request->user()));
    }

    /**
     * Réinitialiser le mot de passe.
     *
     * Le nouveau mot de passe est renvoyé une seule fois dans « mot_de_passe » ; les sessions ouvertes sont fermées.
     */
    public function motDePasse(Utilisateur $utilisateur, GestionUtilisateurs $gestion): JsonResponse
    {
        return response()->json(['mot_de_passe' => $gestion->reinitialiserMotDePasse($utilisateur)]);
    }
}
