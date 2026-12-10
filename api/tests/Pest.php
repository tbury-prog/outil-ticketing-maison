<?php

use App\Enums\Ability;
use App\Enums\Role;
use App\Models\Application;
use App\Models\Service;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Fonctions utilitaires des tests
|--------------------------------------------------------------------------
*/

/** Application de test (code = préfixe, sauf indication contraire). */
function application(string $code = 'CRM', ?string $prefixe = null, bool $active = true): Application
{
    return Application::firstOrCreate(
        ['code' => $code],
        ['nom' => 'Application '.$code, 'prefixe' => $prefixe ?? $code, 'active' => $active],
    );
}

/** Crée un utilisateur de l'équipe et l'authentifie (session). */
function connecte(Role|string $role = Role::Membre, array $attributs = []): Utilisateur
{
    $role = $role instanceof Role ? $role : Role::from($role);
    $utilisateur = Utilisateur::factory()->create(['role' => $role] + $attributs);
    test()->actingAs($utilisateur);

    return $utilisateur;
}

/**
 * Crée un service avec une vraie clé d'API (jeton Sanctum) et l'utilise pour
 * les requêtes suivantes du test.
 *
 * @param  list<Ability>  $abilities
 */
function commeService(array $abilities, string $source = 'crm', ?Application $applicationDefaut = null, bool $actif = true): Service
{
    $service = Service::factory()->create([
        'nom' => strtoupper($source),
        'source' => $source,
        'application_defaut_id' => $applicationDefaut?->id,
        'actif' => $actif,
    ]);
    $jeton = $service->createToken('test', array_map(fn (Ability $a) => $a->value, $abilities))->plainTextToken;
    test()->withToken($jeton);

    return $service;
}

/** Toutes les abilities d'un service. */
function toutesLesAbilities(): array
{
    return Ability::cases();
}
