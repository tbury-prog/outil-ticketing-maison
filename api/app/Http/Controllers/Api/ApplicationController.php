<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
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
     * Désactiver une application (admin).
     *
     * Pas de suppression physique : des tickets y sont rattachés. Elle n'est plus proposée pour les nouveaux tickets.
     */
    public function destroy(Application $application): ApplicationResource
    {
        Gate::authorize('delete', $application);
        $application->update(['active' => false]);

        return new ApplicationResource($application);
    }
}
