<?php

use App\Enums\Ability;
use App\Models\Service;
use Laravel\Sanctum\PersonalAccessToken;

// Clés d'API des services — § 8.2

beforeEach(fn () => application('CRM'));

it('refuse un jeton invalide', function () {
    $this->withToken('1|faux')->getJson('/api/v1/applications')->assertUnauthorized();
});

it('refuse un service désactivé, même avec une clé valide', function () {
    commeService(toutesLesAbilities(), actif: false);

    $this->getJson('/api/v1/applications')->assertUnauthorized();
});

it('limite le débit par jeton', function () {
    config(['tickets.limite_debit' => 3]);
    commeService([Ability::TicketsRead]);

    foreach (range(1, 3) as $i) {
        $this->getJson('/api/v1/applications')->assertOk();
    }
    $this->getJson('/api/v1/applications')->assertStatus(429);
});

it('enregistre la date de dernière utilisation du jeton', function () {
    commeService([Ability::TicketsRead]);

    $this->getJson('/api/v1/applications')->assertOk();

    expect(PersonalAccessToken::sole()->last_used_at)->not->toBeNull();
});

it('stocke les jetons hachés', function () {
    $service = Service::factory()->create();
    $jeton = $service->createToken('test', [Ability::TicketsRead->value]);

    [, $clair] = explode('|', $jeton->plainTextToken);
    expect(PersonalAccessToken::sole()->token)->toBe(hash('sha256', $clair));
});

it('crée un jeton en ligne de commande avec les abilities demandées', function () {
    Service::factory()->create(['source' => 'crm']);

    $this->artisan('tickets:creer-jeton', ['source' => 'crm', '--ability' => ['tickets:create']])->assertSuccessful();
    expect(PersonalAccessToken::sole()->abilities)->toBe(['tickets:create']);

    $this->artisan('tickets:creer-jeton', ['source' => 'crm', '--ability' => ['tout']])->assertFailed();
    $this->artisan('tickets:creer-jeton', ['source' => 'inconnu'])->assertFailed();
});

it('applique à l\'équipe sa propre limite, distincte de celle des jetons', function () {
    config(['tickets.limite_debit' => 2, 'tickets.limite_debit_equipe' => 4]);
    connecte('membre');

    foreach (range(1, 4) as $i) {
        $this->getJson('/api/v1/applications')->assertOk();
    }
    $this->getJson('/api/v1/applications')->assertStatus(429);
});
