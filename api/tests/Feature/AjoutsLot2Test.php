<?php

use App\Enums\Ability;
use App\Enums\StatutTicket;
use App\Models\Categorie;
use App\Models\Ticket;
use App\Models\Utilisateur;

// Ajouts à l'API pour l'interface équipe (lot 2, § 18.3)

beforeEach(function () {
    $this->crm = application('CRM');
});

describe('GET /utilisateurs', function () {
    it('liste les membres actifs de l\'équipe, triés par nom, sans e-mail ni rôle', function () {
        Utilisateur::factory()->create(['nom' => 'Zoé', 'initiales' => 'ZO']);
        Utilisateur::factory()->inactif()->create(['nom' => 'Ancien']);
        connecte('lecteur', ['nom' => 'Albert', 'initiales' => 'AL']);

        $this->getJson('/api/v1/utilisateurs')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0', ['id' => Utilisateur::where('nom', 'Albert')->value('id'), 'nom' => 'Albert', 'initiales' => 'AL'])
            ->assertJsonPath('data.1.nom', 'Zoé');
    });

    it('est réservé à l\'équipe', function () {
        commeService(toutesLesAbilities());

        $this->getJson('/api/v1/utilisateurs')->assertForbidden();
    });
});

it('filtre les tickets terminés depuis une date (termine_depuis)', function () {
    Ticket::factory()->statut(StatutTicket::Fait)->create(['application_id' => $this->crm->id, 'termine_le' => '2026-10-01 12:00:00']); // CRM-1
    Ticket::factory()->statut(StatutTicket::Fait)->create(['application_id' => $this->crm->id, 'termine_le' => '2026-11-15 00:00:00']); // CRM-2
    Ticket::factory()->create(['application_id' => $this->crm->id]);                                                                  // CRM-3, ouvert
    connecte('membre');

    expect(collect($this->getJson('/api/v1/tickets?termine_depuis=2026-11-15')->json('data'))->pluck('reference')->all())
        ->toBe(['CRM-2']);
    $this->getJson('/api/v1/tickets?termine_depuis=15/11/2026')->assertJsonValidationErrors('termine_depuis');
});

it('donne la somme des estimations de toute la liste filtrée dans meta.estimation_heures', function () {
    Ticket::factory()->create(['application_id' => $this->crm->id, 'estimation_heures' => 2.5]);
    Ticket::factory()->create(['application_id' => $this->crm->id, 'estimation_heures' => 4]);
    Ticket::factory()->create(['application_id' => $this->crm->id, 'estimation_heures' => null]);
    Ticket::factory()->statut(StatutTicket::Fait)->create(['application_id' => $this->crm->id, 'estimation_heures' => 10]);
    connecte('membre');

    $this->getJson('/api/v1/tickets?ouverts=1&per_page=1')
        ->assertJsonPath('meta', ['page' => 1, 'per_page' => 1, 'total' => 3, 'estimation_heures' => 6.5]);
});

it('trie par application, catégorie (parente), assigné et demandeur', function () {
    $guides = application('GUIDES', 'GUI');
    $contacts = Categorie::factory()->create(['application_id' => $this->crm->id, 'nom' => 'Contacts']);
    $recherche = Categorie::factory()->sousCategorieDe($contacts)->create(['nom' => 'Zzz recherche']);
    $devis = Categorie::factory()->create(['application_id' => $this->crm->id, 'nom' => 'Devis']);
    $tom = Utilisateur::factory()->create(['nom' => 'Tom']);
    $abel = Utilisateur::factory()->create(['nom' => 'Abel']);

    Ticket::factory()->create(['application_id' => $guides->id, 'assigne_id' => $tom->id, 'demandeur_nom' => 'Bruno']);                                 // GUI-1
    Ticket::factory()->create(['application_id' => $this->crm->id, 'categorie_id' => $devis->id, 'assigne_id' => $abel->id, 'demandeur_nom' => 'Alice']); // CRM-1
    Ticket::factory()->create(['application_id' => $this->crm->id, 'categorie_id' => $recherche->id, 'demandeur_nom' => 'Chloé']);                      // CRM-2
    connecte('membre');

    $ordre = fn (string $tri) => collect($this->getJson("/api/v1/tickets?sort={$tri}")->json('data'))->pluck('reference')->all();

    // Applications : « Application CRM » < « Application GUIDES ».
    expect($ordre('application,reference'))->toBe(['CRM-1', 'CRM-2', 'GUI-1'])
        // Catégories (la sous-catégorie compte pour sa parente « Contacts ») ; sans catégorie en premier.
        ->and($ordre('categorie'))->toBe(['GUI-1', 'CRM-2', 'CRM-1'])
        ->and($ordre('-assigne'))->toBe(['GUI-1', 'CRM-1', 'CRM-2'])
        ->and($ordre('demandeur'))->toBe(['CRM-1', 'GUI-1', 'CRM-2']);
});

it('expose les ajouts aussi aux services « tickets:read »', function () {
    Ticket::factory()->create(['application_id' => $this->crm->id, 'estimation_heures' => 1]);
    commeService([Ability::TicketsRead]);

    $this->getJson('/api/v1/tickets')->assertJsonPath('meta.estimation_heures', 1);
});
