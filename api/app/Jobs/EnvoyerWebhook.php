<?php

namespace App\Jobs;

use App\Models\WebhookLivraison;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Envoie une livraison de webhook (§ 9) : POST JSON signé, délai d'attente de
 * 10 s, sans suivre les redirections. En cas d'échec : 5 nouvelles tentatives,
 * après 1 min, 5 min, 30 min, 2 h et 6 h (6 envois au plus, § 18.5).
 */
class EnvoyerWebhook implements ShouldQueue
{
    use Queueable;

    /** Délais avant chaque nouvelle tentative, en secondes. */
    public const DELAIS = [60, 300, 1800, 7200, 21600];

    public const DELAI_ATTENTE = 10;

    /** Envoi initial + une reprise par délai. Prime sur « queue:work --tries ». */
    public int $tries = 6;

    public function __construct(public int $livraisonId) {}

    public function handle(): void
    {
        $livraison = WebhookLivraison::with('webhook')->find($this->livraisonId);
        if ($livraison === null || $livraison->estLivree()) {
            return;
        }

        $webhook = $livraison->webhook;
        if (! $webhook->actif) {
            $livraison->update(['derniere_erreur' => 'Webhook désactivé : envoi abandonné.']);

            return;
        }

        $corps = json_encode($livraison->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $livraison->tentatives++;

        try {
            $reponse = Http::timeout(self::DELAI_ATTENTE)
                ->connectTimeout(self::DELAI_ATTENTE)
                ->withoutRedirecting()
                ->withUserAgent('Tickets-Webhooks/1.0')
                ->withHeaders([
                    'X-Tickets-Evenement' => $livraison->evenement,
                    'X-Tickets-Signature' => 'sha256='.hash_hmac('sha256', $corps, $webhook->secret),
                ])
                ->withBody($corps, 'application/json')
                ->post($webhook->url);

            $livraison->statut_http = $reponse->status();
            if ($reponse->successful()) {
                $livraison->livre_le = now();
                $livraison->derniere_erreur = null;
                $livraison->save();

                return;
            }
            $livraison->derniere_erreur = 'HTTP '.$reponse->status().' : '.Str::limit(trim($reponse->body()), 500);
        } catch (ConnectionException $exception) {
            $livraison->statut_http = null;
            $livraison->derniere_erreur = 'Serveur injoignable ou délai dépassé : '.Str::limit($exception->getMessage(), 500);
        }

        $livraison->save();
        $this->reessayer();
    }

    /** Remet l'envoi dans la file avec le délai suivant, tant qu'il en reste. */
    private function reessayer(): void
    {
        $tentative = $this->attempts();
        if ($tentative <= count(self::DELAIS)) {
            $this->release(self::DELAIS[$tentative - 1]);
        }
    }
}
