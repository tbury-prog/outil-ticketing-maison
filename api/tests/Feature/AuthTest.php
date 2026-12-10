<?php

use App\Models\Utilisateur;

beforeEach(function () {
    // Requêtes « venant du front » : Sanctum active la session (mode SPA).
    $this->withHeader('Origin', 'http://localhost:5173');
});

it('connecte un utilisateur de l\'équipe et renvoie son profil', function () {
    Utilisateur::factory()->create(['email' => 'tom@exemple.fr', 'password' => 'secret123', 'nom' => 'Tom Bury']);

    $this->postJson('/api/v1/auth/login', ['email' => 'tom@exemple.fr', 'password' => 'secret123'])
        ->assertOk()
        ->assertJsonPath('data.nom', 'Tom Bury')
        ->assertJsonMissingPath('data.password');

    $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.email', 'tom@exemple.fr');
});

it('refuse un mauvais mot de passe', function () {
    Utilisateur::factory()->create(['email' => 'tom@exemple.fr', 'password' => 'secret123']);

    $this->postJson('/api/v1/auth/login', ['email' => 'tom@exemple.fr', 'password' => 'faux'])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Données invalides')
        ->assertJsonValidationErrors('email');
});

it('refuse la connexion d\'un utilisateur désactivé', function () {
    Utilisateur::factory()->inactif()->create(['email' => 'ancien@exemple.fr', 'password' => 'secret123']);

    $this->postJson('/api/v1/auth/login', ['email' => 'ancien@exemple.fr', 'password' => 'secret123'])
        ->assertStatus(422);
});

it('limite les tentatives de connexion', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/v1/auth/login', ['email' => 'x@exemple.fr', 'password' => 'faux'])->assertStatus(422);
    }
    $this->postJson('/api/v1/auth/login', ['email' => 'x@exemple.fr', 'password' => 'faux'])->assertStatus(429);
});

it('déconnecte l\'utilisateur', function () {
    connecte();

    $this->postJson('/api/v1/auth/logout')->assertNoContent();
});

it('renvoie 401 sans authentification', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('message', 'Non authentifié.');
    $this->getJson('/api/v1/tickets')->assertUnauthorized();
});

it('rejette un utilisateur désactivé même avec une session ouverte', function () {
    connecte('membre', ['actif' => false]);

    $this->getJson('/api/v1/tickets')->assertUnauthorized();
});

it('réserve /auth/me aux utilisateurs de l\'équipe', function () {
    commeService(toutesLesAbilities());

    $this->getJson('/api/v1/auth/me')->assertForbidden();
});
