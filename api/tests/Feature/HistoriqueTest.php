<?php

use App\Models\Ticket;

// GET /tickets/{ref}/historique — § 6.5

beforeEach(function () {
    application('CRM');
});

it('liste l\'historique du plus récent au plus ancien', function () {
    connecte('membre', ['nom' => 'Tom Bury']);
    $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'T', 'type' => 'bug'])->assertCreated();
    $this->travel(1)->minutes();
    $this->patchJson('/api/v1/tickets/CRM-1', ['statut' => 'en_cours'])->assertOk();
    $this->travel(1)->minutes();
    $this->postJson('/api/v1/tickets/CRM-1/commentaires', ['texte' => 'Hop'])->assertCreated();

    $this->getJson('/api/v1/tickets/CRM-1/historique')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.action', 'commentaire')
        ->assertJsonPath('data.1.action', 'modification')
        ->assertJsonPath('data.1.champ', 'statut')
        ->assertJsonPath('data.1.ancienne_valeur', 'a_faire')
        ->assertJsonPath('data.1.nouvelle_valeur', 'en_cours')
        ->assertJsonPath('data.1.auteur.nom', 'Tom Bury')
        ->assertJsonPath('data.2.action', 'creation');
});

it('est réservé à l\'équipe', function () {
    Ticket::factory()->create(['application_id' => application('CRM')->id]);
    commeService(toutesLesAbilities());

    $this->getJson('/api/v1/tickets/CRM-1/historique')->assertForbidden();
});
