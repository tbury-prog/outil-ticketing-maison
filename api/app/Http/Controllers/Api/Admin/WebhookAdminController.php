<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WebhookRequest;
use App\Http\Resources\Admin\LivraisonCollection;
use App\Http\Resources\Admin\LivraisonResource;
use App\Http\Resources\Admin\WebhookResource;
use App\Models\Webhook;
use App\Models\WebhookLivraison;
use App\Services\DiffuseurWebhooks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** Webhooks sortants et journal des livraisons (admin, § 9 et § 12.7). */
class WebhookAdminController extends Controller
{
    /** Webhooks, avec leur dernière livraison. */
    public function index(): AnonymousResourceCollection
    {
        return WebhookResource::collection(Webhook::with(['service', 'derniereLivraison'])->orderBy('id')->get());
    }

    /**
     * Créer un webhook.
     *
     * Le secret de signature est généré et renvoyé une seule fois dans « secret ».
     */
    public function store(WebhookRequest $request): JsonResponse
    {
        $secret = Webhook::genererSecret();
        $webhook = Webhook::create($request->validated() + ['secret' => $secret]);

        return (new WebhookResource($webhook->refresh()->load('service')))
            ->additional(['secret' => $secret])
            ->response()->setStatusCode(201);
    }

    /** Modifier un webhook (URL, événements, service, actif). */
    public function update(WebhookRequest $request, Webhook $webhook): WebhookResource
    {
        $webhook->update($request->validated());

        return new WebhookResource($webhook->load('service'));
    }

    /** Supprimer un webhook et son journal. */
    public function destroy(Webhook $webhook): Response
    {
        DB::transaction(function () use ($webhook) {
            $webhook->livraisons()->delete();
            $webhook->delete();
        });

        return response()->noContent();
    }

    /**
     * Régénérer le secret.
     *
     * Le nouveau secret est renvoyé une seule fois ; l'ancien ne signe plus rien.
     */
    public function secret(Webhook $webhook): JsonResponse
    {
        $secret = Webhook::genererSecret();
        $webhook->update(['secret' => $secret]);

        return response()->json(['secret' => $secret]);
    }

    /** Journal des livraisons, de la plus récente à la plus ancienne. */
    public function livraisons(Request $request, Webhook $webhook): LivraisonCollection
    {
        $livraisons = $webhook->livraisons()
            ->latest('id')
            ->paginate(min($request->integer('per_page', 50), 100))
            ->through(fn (WebhookLivraison $l) => $l->setRelation('webhook', $webhook));

        return new LivraisonCollection($livraisons);
    }

    /**
     * Renvoyer une livraison.
     *
     * La même charge utile part dans une nouvelle livraison, journalisée à part.
     */
    public function renvoyer(Webhook $webhook, WebhookLivraison $livraison, DiffuseurWebhooks $diffuseur): JsonResponse
    {
        abort_unless($webhook->actif, 422, 'Activez le webhook avant de renvoyer une livraison.');

        return (new LivraisonResource($diffuseur->renvoyer($livraison)->refresh()->setRelation('webhook', $webhook)))
            ->response()->setStatusCode(202);
    }
}
