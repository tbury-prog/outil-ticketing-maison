<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequest;
use App\Http\Resources\Admin\ServiceResource;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Services clients de l'API (admin, § 12.7). */
class ServiceAdminController extends Controller
{
    /** Tous les services, avec leur nombre de clés d'API. */
    public function index(): AnonymousResourceCollection
    {
        return ServiceResource::collection(
            Service::with('applicationDefaut')->withCount('tokens')->orderBy('nom')->get(),
        );
    }

    /** Créer un service. La source (minuscules, chiffres, « - », « _ ») n'est plus modifiable ensuite. */
    public function store(ServiceRequest $request): JsonResponse
    {
        $service = Service::create($request->donnees());

        return (new ServiceResource($service->refresh()->load('applicationDefaut')->loadCount('tokens')))
            ->response()->setStatusCode(201);
    }

    /** Modifier un service (nom, application par défaut, actif). */
    public function update(ServiceRequest $request, Service $service): ServiceResource
    {
        $service->update($request->donnees());

        return new ServiceResource($service->load('applicationDefaut')->loadCount('tokens'));
    }

    /** Désactiver un service : ses clés d'API sont refusées tant qu'il est désactivé. */
    public function destroy(Service $service): ServiceResource
    {
        $service->update(['actif' => false]);

        return new ServiceResource($service->load('applicationDefaut')->loadCount('tokens'));
    }
}
