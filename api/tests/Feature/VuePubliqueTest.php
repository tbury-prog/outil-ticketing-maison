<?php

use App\Enums\Ability;
use App\Enums\PrioriteTicket;
use App\Enums\StatutTicket;
use App\Enums\TypeActeur;
use App\Models\Commentaire;
use App\Models\Ticket;
use App\Models\Utilisateur;

// GET /demandeurs/{source}/{externalId}/tickets — § 6.2, § 8.3 et § 8.4

beforeEach(function () {
    $crm = application('CRM');
    $tom = Utilisateur::factory()->create();

    $this->travelTo('2026-11-25 09:12:00');
    // CRM-1 : demande de Marie (1234), prise en compte, avec un commentaire interne et un public.
    $this->ticket = Ticket::factory()->deSource('crm', '1234', 'Marie Dupont')->statut(StatutTicket::AFaire)->create([
        'application_id' => $crm->id,
        'titre' => 'SIRET obligatoire à la création d\'une entreprise',
        'type' => 'amelioration',
        'priorite' => PrioriteTicket::Haute,
        'estimation_heures' => 3,
        'assigne_id' => $tom->id,
    ]);
    Commentaire::factory()->create(['ticket_id' => $this->ticket->id, 'texte' => 'Note interne secrète']);
    Commentaire::factory()->publique()->create(['ticket_id' => $this->ticket->id, 'texte' => 'Prévu pour la prochaine mise à jour.', 'auteur_nom' => 'Tom Bury']);
    Commentaire::factory()->publique()->create([
        'ticket_id' => $this->ticket->id, 'texte' => 'Merci !', 'auteur_type' => TypeActeur::Service, 'auteur_nom' => 'Marie Dupont',
    ]);

    $this->travelTo('2026-11-26 10:00:00');
    // CRM-2 : autre demande de Marie, livrée. CRM-3 : demande d'un autre utilisateur. CRM-4 : même id, autre source.
    Ticket::factory()->deSource('crm', '1234')->statut(StatutTicket::Fait)->create(['application_id' => $crm->id]);
    Ticket::factory()->deSource('crm', '9999')->create(['application_id' => $crm->id]);
    Ticket::factory()->deSource('guides', '1234')->create(['application_id' => $crm->id]);
});

it('liste les demandes du demandeur, de la plus récente à la plus ancienne', function () {
    commeService([Ability::TicketsReadOwn], 'crm');

    $this->getJson('/api/v1/demandeurs/crm/1234/tickets')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.reference', 'CRM-2')
        ->assertJsonPath('data.0.statut_public', 'livree')
        ->assertJsonPath('data.0.etape', 3)
        ->assertJsonPath('meta.total', 2);
});

it('respecte le format du § 8.4 et n\'expose que les commentaires publics', function () {
    commeService([Ability::TicketsReadOwn], 'crm');

    $demande = $this->getJson('/api/v1/demandeurs/crm/1234/tickets')->json('data.1');

    expect($demande)->toBe([
        'reference' => 'CRM-1',
        'titre' => 'SIRET obligatoire à la création d\'une entreprise',
        'type' => 'amelioration',
        'statut_public' => 'prise_en_compte',
        'etape' => 1,
        'created_at' => '2026-11-25T09:12:00Z',
        'commentaires_publics' => [
            ['auteur' => 'Équipe', 'texte' => 'Prévu pour la prochaine mise à jour.', 'created_at' => '2026-11-25T09:12:00Z'],
            ['auteur' => 'Marie Dupont', 'texte' => 'Merci !', 'created_at' => '2026-11-25T09:12:00Z'],
        ],
    ]);
});

it('n\'expose jamais les champs internes', function () {
    commeService([Ability::TicketsReadOwn], 'crm');

    $json = $this->getJson('/api/v1/demandeurs/crm/1234/tickets/CRM-1')->assertOk()->json('data');

    expect($json)->not->toHaveKeys(['id', 'statut', 'assigne', 'estimation_heures', 'priorite', 'historique', 'position'])
        ->and(json_encode($json))->not->toContain('Note interne secrète')
        ->and($json['description'])->not->toBeNull();
});

it('affiche « Non retenue » à l\'étape 1 pour un ticket refusé', function () {
    $this->ticket->forceFill(['statut' => StatutTicket::Refuse])->save();
    commeService([Ability::TicketsReadOwn], 'crm');

    $this->getJson('/api/v1/demandeurs/crm/1234/tickets/CRM-1')
        ->assertJsonPath('data.statut_public', 'non_retenue')
        ->assertJsonPath('data.etape', 1);
});

it('renvoie 404 pour la demande d\'un autre demandeur', function () {
    commeService([Ability::TicketsReadOwn], 'crm');

    $this->getJson('/api/v1/demandeurs/crm/1234/tickets/CRM-3')->assertNotFound();
});

it('exclut les tickets supprimés', function () {
    $this->ticket->delete();
    commeService([Ability::TicketsReadOwn], 'crm');

    $this->getJson('/api/v1/demandeurs/crm/1234/tickets')->assertJsonCount(1, 'data');
});

it('refuse un service d\'une autre source', function () {
    commeService([Ability::TicketsReadOwn], 'guides');

    $this->getJson('/api/v1/demandeurs/crm/1234/tickets')->assertForbidden();
    $this->getJson('/api/v1/demandeurs/crm/1234/tickets/CRM-1')->assertForbidden();
});

it('refuse un service sans « tickets:read-own »', function () {
    commeService([Ability::TicketsCreate, Ability::CommentsCreate], 'crm');

    $this->getJson('/api/v1/demandeurs/crm/1234/tickets')->assertForbidden();
});

it('est réservée aux services', function () {
    connecte('admin');

    $this->getJson('/api/v1/demandeurs/crm/1234/tickets')->assertForbidden();
});
