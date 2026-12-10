<?php

use App\Enums\Ability;
use App\Enums\StatutTicket;
use App\Models\Ticket;
use App\Models\TypeTicket;

// Types de ticket gérés dans l'administration — § 18.6

beforeEach(function () {
    $this->crm = application('CRM');
});

it('part des trois types du cahier des charges', function () {
    connecte('lecteur');

    $this->getJson('/api/v1/types')->assertOk()->assertJsonPath('data', [
        ['code' => 'bug', 'libelle' => 'Bug', 'couleur' => '#DC2626', 'ordre' => 1, 'active' => true],
        ['code' => 'amelioration', 'libelle' => 'Amélioration', 'couleur' => '#2563EB', 'ordre' => 2, 'active' => true],
        ['code' => 'nouveaute', 'libelle' => 'Nouvelle fonctionnalité', 'couleur' => '#059669', 'ordre' => 3, 'active' => true],
    ]);
});

it('liste les types pour un service, quelles que soient ses abilities', function () {
    commeService([Ability::TicketsCreate]);
    $this->getJson('/api/v1/types')->assertOk()->assertJsonCount(3, 'data');
});

it('permet à un admin de créer un type, utilisable aussitôt sur un ticket', function () {
    connecte('admin');

    $this->postJson('/api/v1/types', ['code' => 'question', 'libelle' => 'Question', 'couleur' => '#7c3aed', 'ordre' => 4])
        ->assertCreated()
        ->assertJsonPath('data.couleur', '#7C3AED')
        ->assertJsonPath('data.active', true);

    $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'Comment exporter ?', 'type' => 'question'])
        ->assertCreated()
        ->assertJsonPath('data.type', 'question');
});

it('valide le code (format, unicité) et la couleur', function () {
    connecte('admin');

    $this->postJson('/api/v1/types', ['code' => 'bug', 'libelle' => 'X', 'couleur' => '#000000'])
        ->assertJsonValidationErrors('code');
    $this->postJson('/api/v1/types', ['code' => 'Une Question', 'libelle' => 'X', 'couleur' => 'violet'])
        ->assertJsonValidationErrors(['code', 'couleur']);
});

it('permet de modifier libellé, couleur et ordre, mais pas le code', function () {
    connecte('admin');

    $this->patchJson('/api/v1/types/nouveaute', ['libelle' => 'Nouveauté', 'couleur' => '#0d9488', 'ordre' => 9])
        ->assertOk()
        ->assertJsonPath('data.libelle', 'Nouveauté')
        ->assertJsonPath('data.couleur', '#0D9488')
        ->assertJsonPath('data.ordre', 9);
    $this->patchJson('/api/v1/types/nouveaute', ['code' => 'nouveau'])->assertJsonValidationErrors('code');
});

it('refuse un type désactivé sur un nouveau ticket, mais le garde sur un ticket existant', function () {
    $ticket = Ticket::factory()->create(['application_id' => $this->crm->id, 'type' => 'bug']);
    TypeTicket::where('code', 'bug')->update(['active' => false]);
    connecte('membre');

    $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'T', 'type' => 'bug'])
        ->assertJsonValidationErrors('type');
    $this->patchJson("/api/v1/tickets/{$ticket->reference}", ['type' => 'bug', 'titre' => 'Renommé'])
        ->assertOk();
    $this->patchJson("/api/v1/tickets/{$ticket->reference}", ['type' => 'inconnu'])
        ->assertJsonValidationErrors('type');
});

it('supprime un type qui n\'a jamais servi', function () {
    TypeTicket::factory()->create(['code' => 'question']);
    connecte('admin');

    $this->deleteJson('/api/v1/types/question')->assertNoContent();
    expect(TypeTicket::where('code', 'question')->exists())->toBeFalse();
});

it('refuse de supprimer un type utilisé par un ticket, même supprimé', function () {
    Ticket::factory()->create(['application_id' => $this->crm->id, 'type' => 'bug'])->delete();
    connecte('admin');

    $this->deleteJson('/api/v1/types/bug')
        ->assertUnprocessable()
        ->assertJsonPath('errors.type.0', 'Le type est utilisé par 1 ticket : désactivez-le plutôt.');
});

it('refuse de supprimer un type cité dans l\'historique', function () {
    TypeTicket::factory()->create(['code' => 'question']);
    $ticket = Ticket::factory()->create(['application_id' => $this->crm->id, 'type' => 'question']);
    connecte('admin');
    $this->patchJson("/api/v1/tickets/{$ticket->reference}", ['type' => 'bug'])->assertOk();

    $this->deleteJson('/api/v1/types/question')
        ->assertUnprocessable()
        ->assertJsonPath('errors.type.0', "Le type figure dans l'historique de tickets : désactivez-le plutôt.");
});

it('réserve la gestion aux admins', function () {
    connecte('membre');

    $this->postJson('/api/v1/types', ['code' => 'x', 'libelle' => 'X', 'couleur' => '#000000'])->assertForbidden();
    $this->patchJson('/api/v1/types/bug', ['libelle' => 'X'])->assertForbidden();
    $this->deleteJson('/api/v1/types/bug')->assertForbidden();
});

it('montre dans les statistiques les types désactivés qui ont encore des tickets ouverts', function () {
    TypeTicket::factory()->create(['code' => 'ancien', 'libelle' => 'Ancien', 'couleur' => '#111111', 'ordre' => 0, 'active' => false]);
    TypeTicket::factory()->create(['code' => 'oublie', 'active' => false]);
    Ticket::factory()->statut(StatutTicket::AFaire)->create(['application_id' => $this->crm->id, 'type' => 'ancien']);
    connecte('membre');

    $this->getJson('/api/v1/stats')
        ->assertJsonPath('data.repartition.par_type.0', ['type' => 'ancien', 'libelle' => 'Ancien', 'couleur' => '#111111', 'total' => 1])
        ->assertJsonCount(4, 'data.repartition.par_type');
});
