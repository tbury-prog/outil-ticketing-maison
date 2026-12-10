<?php

use App\Models\Service;
use App\Models\Ticket;

// /admin/services et /admin/services/{id}/jetons — § 8.2 et § 12.7

beforeEach(function () {
    $this->crm = application('CRM');
    connecte('admin');
});

it('crée, liste et modifie un service', function () {
    $id = $this->postJson('/api/v1/admin/services', [
        'nom' => 'CRM', 'source' => 'crm', 'application_defaut' => 'CRM',
    ])->assertCreated()
        ->assertJsonPath('data.source', 'crm')
        ->assertJsonPath('data.application_defaut', 'CRM')
        ->assertJsonPath('data.nombre_jetons', 0)
        ->json('data.id');

    $this->patchJson("/api/v1/admin/services/{$id}", ['nom' => 'CRM interne', 'application_defaut' => null])
        ->assertOk()
        ->assertJsonPath('data.nom', 'CRM interne')
        ->assertJsonPath('data.application_defaut', null);
    $this->getJson('/api/v1/admin/services')->assertJsonPath('data.0.nom', 'CRM interne');
});

it('valide la source, unique et non modifiable', function () {
    Service::factory()->create(['source' => 'crm']);

    $this->postJson('/api/v1/admin/services', ['nom' => 'X', 'source' => 'crm'])->assertJsonValidationErrors('source');
    $this->postJson('/api/v1/admin/services', ['nom' => 'X', 'source' => 'Mon CRM'])->assertJsonValidationErrors('source');
    $service = Service::first();
    $this->patchJson("/api/v1/admin/services/{$service->id}", ['source' => 'autre'])->assertJsonValidationErrors('source');
});

it('crée une clé d\'API affichée une seule fois, avec ses abilities', function () {
    $service = Service::factory()->create(['source' => 'crm', 'application_defaut_id' => $this->crm->id]);

    $reponse = $this->postJson("/api/v1/admin/services/{$service->id}/jetons", [
        'nom' => 'production', 'abilities' => ['tickets:create', 'tickets:read-own'],
    ])->assertCreated()
        ->assertJsonPath('data.nom', 'production')
        ->assertJsonPath('data.abilities', ['tickets:create', 'tickets:read-own'])
        ->assertJsonPath('data.derniere_utilisation', null);
    $jeton = $reponse->json('jeton');

    $this->getJson("/api/v1/admin/services/{$service->id}/jetons")
        ->assertJsonCount(1, 'data')
        ->assertDontSee(explode('|', $jeton)[1]);

    // La clé fonctionne, dans la limite de ses abilities.
    $this->app['auth']->forgetGuards();
    $this->withToken($jeton)->postJson('/api/v1/tickets', [
        'titre' => 'Depuis le CRM', 'type' => 'bug', 'demandeur' => ['id' => '1', 'nom' => 'Marie'],
    ])->assertCreated();
    $this->withToken($jeton)->getJson('/api/v1/tickets')->assertForbidden();
});

it('refuse une ability inconnue ou une clé sans ability', function () {
    $service = Service::factory()->create();

    $this->postJson("/api/v1/admin/services/{$service->id}/jetons", ['nom' => 'x', 'abilities' => ['*']])
        ->assertJsonValidationErrors('abilities.0');
    $this->postJson("/api/v1/admin/services/{$service->id}/jetons", ['nom' => 'x', 'abilities' => []])
        ->assertJsonValidationErrors('abilities');
});

it('affiche la date de dernière utilisation d\'une clé', function () {
    $service = Service::factory()->create(['source' => 'crm']);
    $nouveau = $service->createToken('prod', ['tickets:read-own']);
    $nouveau->accessToken->forceFill(['last_used_at' => '2026-12-09 08:00:00'])->save();

    $this->getJson("/api/v1/admin/services/{$service->id}/jetons")
        ->assertJsonPath('data.0.derniere_utilisation', '2026-12-09T08:00:00Z');
});

it('révoque une clé d\'API, refusée aussitôt', function () {
    $service = Service::factory()->create(['source' => 'crm']);
    $nouveau = $service->createToken('prod', ['tickets:read-own']);

    $this->deleteJson("/api/v1/admin/services/{$service->id}/jetons/{$nouveau->accessToken->id}")->assertNoContent();

    $this->app['auth']->forgetGuards();
    $this->withToken($nouveau->plainTextToken)->getJson('/api/v1/demandeurs/crm/1/tickets')->assertUnauthorized();
});

it('ne révoque que les clés du service indiqué', function () {
    $service = Service::factory()->create(['source' => 'crm']);
    $autre = Service::factory()->create(['source' => 'guides'])->createToken('prod', ['tickets:read-own']);

    $this->deleteJson("/api/v1/admin/services/{$service->id}/jetons/{$autre->accessToken->id}")->assertNotFound();
});

it('désactive un service : ses clés sont refusées', function () {
    $service = Service::factory()->create(['source' => 'crm']);
    $jeton = $service->createToken('prod', ['tickets:read-own'])->plainTextToken;

    $this->deleteJson("/api/v1/admin/services/{$service->id}")->assertOk()->assertJsonPath('data.actif', false);

    $this->app['auth']->forgetGuards();
    $this->withToken($jeton)->getJson('/api/v1/demandeurs/crm/1/tickets')->assertUnauthorized();
    expect(Ticket::count())->toBe(0);
});
