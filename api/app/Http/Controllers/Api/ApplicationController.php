<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Services\SuppressionReferentiels;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ApplicationController extends Controller
{
    /** Applications (référentiel), actives et inactives. */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Application::class);

        return ApplicationResource::collection(Application::orderBy('nom')->get());
    }

    /** Créer une application (admin). */
    public function store(ApplicationRequest $request): JsonResponse
    {
        $application = Application::create($request->validated());

        return (new ApplicationResource($application->refresh()))->response()->setStatusCode(201);
    }

    /** Modifier une application (admin). Le code et le préfixe ne sont pas modifiables. */
    public function update(ApplicationRequest $request, Application $application): ApplicationResource
    {
        $application->update($request->validated());

        return new ApplicationResource($application);
    }

    /**
     * Supprimer une application (admin).
     *
     * Seulement si elle n'a jamais servi : aucun ticket (même supprimé) et aucun service ne s'y rattache.
     * Ses catégories sont supprimées avec elle. Sinon 422 : il faut la désactiver (`PATCH` avec `active: false`).
     */
    public function destroy(Application $application, SuppressionReferentiels $suppression): Response
    {
        Gate::authorize('delete', $application);

        $suppression->application($application);

        return response()->noContent();
    }
}
