<?php

use App\Jobs\EnvoyerWebhook;
use App\Models\Service;
use App\Models\Webhook;
use Illuminate\Support\Facades\Queue;

// /admin/webhooks — § 9 et § 12.7

beforeEach(function () {
    connecte('admin');
});

it('crée un webhook avec un secret généré, affiché une seule fois', function () {
    $service = Service::factory()->create();

    $reponse = $this->postJson('/api/v1/admin/webhooks', [
        'url' => 'https://crm.exemple.test/hook',
        'evenements' => ['ticket.statut_change', 'commentaire.public_ajoute'],
        'service_id' => $service->id,
    ])->assertCreated()
        ->assertJsonPath('data.service.id', $service->id)
        ->assertJsonPath('data.actif', true)
        ->assertJsonMissingPath('data.secret');

    $secret = $reponse->json('secret');
    expect($secret)->toMatch('/^[0-9a-f]{64}$/')
        ->and(Webhook::first()->secret)->toBe($secret);
    $this->getJson('/api/v1/admin/webhooks')->assertDontSee($secret);
});

it('exige HTTPS hors développement, et des événements connus', function () {
    config(['tickets.webhooks_http_autorise' => false]);

    $this->postJson('/api/v1/admin/webhooks', ['url' => 'http://crm.exemple.test/hook', 'evenements' => ['ticket.supprime']])
        ->assertJsonValidationErrors(['url', 'evenements.0'])
        ->assertJsonPath('errors.url.0', 'L\'URL doit commencer par https://.');
    $this->postJson('/api/v1/admin/webhooks', ['url' => 'ftp://crm.exemple.test', 'evenements' => []])
        ->assertJsonValidationErrors(['url', 'evenements']);
});

it('accepte HTTP en développement', function () {
    config(['tickets.webhooks_http_autorise' => true]);

    $this->postJson('/api/v1/admin/webhooks', ['url' => 'http://localhost:8080/hook', 'evenements' => ['ticket.cree']])
        ->assertCreated();
});

it('modifie, désactive et supprime un webhook', function () {
    $webhook = Webhook::factory()->create();
    $webhook->livraisons()->create(['evenement' => 'ticket.cree', 'payload' => []]);

    $this->patchJson("/api/v1/admin/webhooks/{$webhook->id}", ['actif' => false, 'evenements' => ['ticket.cree']])
        ->assertOk()
        ->assertJsonPath('data.actif', false)
        ->assertJsonPath('data.evenements', ['ticket.cree']);

    $this->deleteJson("/api/v1/admin/webhooks/{$webhook->id}")->assertNoContent();
    expect(Webhook::count())->toBe(0);
});

it('régénère le secret', function () {
    $webhook = Webhook::factory()->create(['secret' => str_repeat('a', 64)]);

    $secret = $this->postJson("/api/v1/admin/webhooks/{$webhook->id}/secret")->assertOk()->json('secret');

    expect($secret)->not->toBe(str_repeat('a', 64))
        ->and($webhook->fresh()->secret)->toBe($secret);
});

it('affiche le journal des livraisons, la plus récente d\'abord, avec leur état', function () {
    $webhook = Webhook::factory()->create();
    $webhook->livraisons()->create(['evenement' => 'ticket.cree', 'payload' => ['a' => 1], 'tentatives' => 1, 'statut_http' => 200, 'livre_le' => now()]);
    $webhook->livraisons()->create(['evenement' => 'ticket.cree', 'payload' => ['a' => 2], 'tentatives' => 6, 'statut_http' => 500, 'derniere_erreur' => 'HTTP 500']);
    $webhook->livraisons()->create(['evenement' => 'ticket.cree', 'payload' => ['a' => 3], 'tentatives' => 2, 'statut_http' => 503]);

    $this->getJson("/api/v1/admin/webhooks/{$webhook->id}/livraisons")
        ->assertOk()
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('data.*.etat', ['en_attente', 'echec', 'livree']);
    $this->getJson('/api/v1/admin/webhooks')->assertJsonPath('data.0.derniere_livraison.etat', 'en_attente');
});

it('renvoie une livraison dans une nouvelle livraison', function () {
    Queue::fake();
    $webhook = Webhook::factory()->create();
    $echec = $webhook->livraisons()->create(['evenement' => 'ticket.cree', 'payload' => ['data' => ['reference' => 'CRM-1']], 'tentatives' => 6]);

    $this->postJson("/api/v1/admin/webhooks/{$webhook->id}/livraisons/{$echec->id}/renvoyer")
        ->assertAccepted()
        ->assertJsonPath('data.tentatives', 0)
        ->assertJsonPath('data.payload', ['data' => ['reference' => 'CRM-1']]);

    expect($webhook->livraisons()->count())->toBe(2);
    Queue::assertPushed(EnvoyerWebhook::class, fn ($job) => $job->livraisonId !== $echec->id);
});

it('refuse de renvoyer la livraison d\'un autre webhook, ou d\'un webhook désactivé', function () {
    $webhook = Webhook::factory()->create();
    $autre = Webhook::factory()->create()->livraisons()->create(['evenement' => 'ticket.cree', 'payload' => []]);
    $this->postJson("/api/v1/admin/webhooks/{$webhook->id}/livraisons/{$autre->id}/renvoyer")->assertNotFound();

    $inactif = Webhook::factory()->create(['actif' => false]);
    $livraison = $inactif->livraisons()->create(['evenement' => 'ticket.cree', 'payload' => []]);
    $this->postJson("/api/v1/admin/webhooks/{$inactif->id}/livraisons/{$livraison->id}/renvoyer")->assertUnprocessable();
});
