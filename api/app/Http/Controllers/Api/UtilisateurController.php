<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MembreResource;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Membres actifs de l'équipe, pour les listes déroulantes (« Assigné »).
 * La gestion des utilisateurs (admin) est sous /admin/utilisateurs (lot 4).
 */
class UtilisateurController extends Controller
{
    /** Membres actifs de l'équipe (réservé à l'équipe). */
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user() instanceof Utilisateur, 403, 'Réservé aux utilisateurs de l\'équipe.');

        return MembreResource::collection(Utilisateur::where('actif', true)->orderBy('nom')->get());
    }
}
