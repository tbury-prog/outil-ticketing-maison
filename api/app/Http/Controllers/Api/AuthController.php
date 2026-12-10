<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangerMotDePasseRequest;
use App\Http\Requests\ConnexionRequest;
use App\Http\Resources\UtilisateurResource;
use App\Models\Utilisateur;
use App\Services\GestionUtilisateurs;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Connexion de l'équipe (Sanctum SPA : cookie de session + CSRF).
 * Le front appelle d'abord GET /sanctum/csrf-cookie.
 */
class AuthController extends Controller
{
    /**
     * Connexion.
     *
     * @unauthenticated
     */
    public function login(ConnexionRequest $request): UtilisateurResource
    {
        $identifiants = $request->validated() + ['actif' => true];

        if (! Auth::guard('web')->attempt($identifiants)) {
            throw ValidationException::withMessages(['email' => 'Identifiants invalides.']);
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        /** @var Utilisateur $utilisateur */
        $utilisateur = Auth::guard('web')->user();

        return new UtilisateurResource($utilisateur);
    }

    /** Déconnexion. */
    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }

    /** Utilisateur connecté. */
    public function me(Request $request): UtilisateurResource
    {
        $utilisateur = $request->user();
        abort_unless($utilisateur instanceof Utilisateur, 403, 'Réservé aux utilisateurs de l\'équipe.');

        return new UtilisateurResource($utilisateur);
    }

    /**
     * Changer son mot de passe.
     *
     * 12 caractères au moins. Les autres sessions de l'utilisateur sont fermées.
     */
    public function motDePasse(ChangerMotDePasseRequest $request, GestionUtilisateurs $gestion): Response
    {
        $gestion->changerMotDePasse(
            $request->user(),
            $request->validated('mot_de_passe'),
            $request->hasSession() ? $request->session()->getId() : null,
        );

        return response()->noContent();
    }
}
