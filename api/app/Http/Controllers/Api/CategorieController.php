<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategorieRequest;
use App\Http\Resources\CategorieResource;
use App\Models\Categorie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class CategorieController extends Controller
{
    /**
     * Catégories d'une application, en arbre (catégories et leurs sous-catégories), triées par ordre.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Categorie::class);
        $request->validate(['application' => ['required', 'string', 'exists:applications,code']]);

        $categories = Categorie::query()
            ->whereNull('parent_id')
            ->whereHas('application', fn ($q) => $q->where('code', $request->query('application')))
            ->with('enfants')
            ->orderBy('ordre')
            ->orderBy('nom')
            ->get();

        return CategorieResource::collection($categories);
    }

    /** Créer une catégorie ou une sous-catégorie (admin). */
    public function store(CategorieRequest $request): JsonResponse
    {
        $donnees = $request->safe()->except('application');
        $categorie = Categorie::create($donnees + ['application_id' => $request->applicationCible()->id]);

        return (new CategorieResource($categorie->refresh()))->response()->setStatusCode(201);
    }

    /** Modifier une catégorie (admin). */
    public function update(CategorieRequest $request, Categorie $categorie): CategorieResource
    {
        $categorie->update($request->validated());

        return new CategorieResource($categorie);
    }

    /**
     * Désactiver une catégorie (admin).
     *
     * Pas de suppression physique : des tickets peuvent y être rattachés.
     */
    public function destroy(Categorie $categorie): CategorieResource
    {
        Gate::authorize('delete', $categorie);
        $categorie->update(['active' => false]);

        return new CategorieResource($categorie);
    }
}
