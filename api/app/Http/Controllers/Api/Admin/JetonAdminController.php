<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JetonRequest;
use App\Http\Resources\Admin\JetonResource;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Clés d'API (jetons Sanctum) d'un service (admin, § 8.2 et § 12.7). */
class JetonAdminController extends Controller
{
    /** Clés d'un service, avec leur date de dernière utilisation. */
    public function index(Service $service): AnonymousResourceCollection
    {
        return JetonResource::collection($service->tokens()->latest()->get());
    }

    /**
     * Créer une clé d'API.
     *
     * Le jeton en clair est renvoyé une seule fois dans « jeton » : seul son hachage est enregistré.
     */
    public function store(JetonRequest $request, Service $service): JsonResponse
    {
        $nouveau = $service->createToken($request->validated('nom'), array_values($request->validated('abilities')));

        return (new JetonResource($nouveau->accessToken))
            ->additional(['jeton' => $nouveau->plainTextToken])
            ->response()->setStatusCode(201);
    }

    /** Révoquer une clé d'API : elle est refusée immédiatement. */
    public function destroy(Service $service, int $jeton): Response
    {
        $service->tokens()->whereKey($jeton)->firstOrFail()->delete();

        return response()->noContent();
    }
}
