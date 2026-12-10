<?php

use App\Jobs\EnvoyerWebhook;
use App\Models\Webhook;
use App\Models\WebhookLivraison;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

// Envoi d'un webhook : signature, délai, nouvelles tentatives — § 9

beforeEach(function () {
    $this->secret = str_repeat('a', 64);
    $this->webhook = Webhook::factory()->create(['url' => 'https://crm.exemple.test/hook', 'secret' => $this->secret]);
    $this->livraison = $this->webhook->livraisons()->create([
        'evenement' => 'ticket.statut_change',
        'payload' => ['evenement' => 'ticket.statut_change', 'date' => '2026-12-10T09:00:00Z', 'data' => ['reference' => 'CRM-42', 'titre' => 'Café']],
    ]);
});

/** Exécute l'envoi comme le ferait le worker, à la tentative donnée. */
function envoyer(WebhookLivraison $livraison, int $tentative = 1): EnvoyerWebhook
{
    $job = (new EnvoyerWebhook($livraison->id))->withFakeQueueInteractions();
    $job->job->attempts = $tentative;
    $job->handle();

    return $job;
}

it('poste la charge utile en JSON, signée en HMAC-SHA256 du corps brut', function () {
    Http::fake(['*' => Http::response('ok', 200)]);

    envoyer($this->livraison)->assertNotReleased();

    Http::assertSent(function (Request $requete) {
        $corps = $requete->body();

        return $requete->url() === 'https://crm.exemple.test/hook'
            && $requete->method() === 'POST'
            && $requete->header('Content-Type')[0] === 'application/json'
            && $requete->header('X-Tickets-Evenement')[0] === 'ticket.statut_change'
            && $requete->header('X-Tickets-Signature')[0] === 'sha256='.hash_hmac('sha256', $corps, $this->secret)
            && json_decode($corps, true)['data']['reference'] === 'CRM-42'
            && str_contains($corps, '"titre":"Café"');
    });
    $this->livraison->refresh();
    expect($this->livraison->livre_le)->not->toBeNull()
        ->and($this->livraison->statut_http)->toBe(200)
        ->and($this->livraison->tentatives)->toBe(1)
        ->and($this->livraison->derniere_erreur)->toBeNull();
});

it('retente après 1 min, 5 min, 30 min, 2 h puis 6 h, et s\'arrête après 6 envois', function () {
    Http::fake(['*' => Http::response('Erreur interne', 500)]);

    foreach ([1 => 60, 2 => 300, 3 => 1800, 4 => 7200, 5 => 21600] as $tentative => $delai) {
        envoyer($this->livraison, $tentative)->assertReleased($delai);
    }
    envoyer($this->livraison, 6)->assertNotReleased();

    $this->livraison->refresh();
    expect($this->livraison->tentatives)->toBe(6)
        ->and($this->livraison->statut_http)->toBe(500)
        ->and($this->livraison->livre_le)->toBeNull()
        ->and($this->livraison->derniere_erreur)->toBe('HTTP 500 : Erreur interne');
    expect((new EnvoyerWebhook(1))->tries)->toBe(6);
});

it('journalise un serveur injoignable ou trop lent (10 s) et retente', function () {
    Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

    envoyer($this->livraison)->assertReleased(60);

    expect($this->livraison->refresh()->derniere_erreur)->toContain('Serveur injoignable ou délai dépassé')
        ->and($this->livraison->statut_http)->toBeNull();
});

it('ne suit pas les redirections', function () {
    Http::fake(['*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/'])]);

    envoyer($this->livraison)->assertReleased(60);

    Http::assertSentCount(1);
    expect($this->livraison->refresh()->statut_http)->toBe(302);
});

it('abandonne l\'envoi si le webhook a été désactivé', function () {
    Http::fake();
    $this->webhook->update(['actif' => false]);

    envoyer($this->livraison)->assertNotReleased();

    Http::assertNothingSent();
    expect($this->livraison->refresh()->derniere_erreur)->toBe('Webhook désactivé : envoi abandonné.');
});

it('n\'envoie pas deux fois une livraison réussie', function () {
    Http::fake();
    $this->livraison->update(['livre_le' => now()]);

    envoyer($this->livraison);

    Http::assertNothingSent();
});

it('chiffre le secret en base et ne l\'expose jamais', function () {
    $brut = DB::table('webhooks')->where('id', $this->webhook->id)->value('secret');

    expect($brut)->not->toContain($this->secret)
        ->and($this->webhook->fresh()->secret)->toBe($this->secret)
        ->and($this->webhook->toArray())->not->toHaveKey('secret');
});
