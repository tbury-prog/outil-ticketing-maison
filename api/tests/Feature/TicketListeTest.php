<?php

use App\Enums\Ability;
use App\Enums\PrioriteTicket;
use App\Enums\StatutTicket;
use App\Enums\TypeTicket;
use App\Models\Categorie;
use App\Models\Ticket;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;

// GET /tickets et GET /tickets/{ref} — § 8.1 et § 8.3

beforeEach(function () {
    $this->crm = application('CRM');
    $this->guides = application('GUIDES', 'GUI');
});

function references($reponse): array
{
    return collect($reponse->json('data'))->pluck('reference')->all();
}

it('pagine au format du § 8.1', function () {
    Ticket::factory()->count(3)->create(['application_id' => $this->crm->id]);
    connecte('membre');

    $this->getJson('/api/v1/tickets?per_page=2&page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta', ['page' => 2, 'per_page' => 2, 'total' => 3, 'estimation_heures' => 0])
        ->assertJsonMissingPath('links');
});

it('pagine par 50 par défaut et 100 au maximum', function () {
    connecte('membre');

    $this->getJson('/api/v1/tickets')->assertJsonPath('meta.per_page', 50);
    $this->getJson('/api/v1/tickets?per_page=101')->assertJsonValidationErrors('per_page');
});

it('filtre par application, statut (multiple), type, priorité et « ouverts »', function () {
    Ticket::factory()->statut(StatutTicket::AFaire)->create(['application_id' => $this->crm->id, 'type' => TypeTicket::Bug, 'priorite' => PrioriteTicket::Haute]);   // CRM-1
    Ticket::factory()->statut(StatutTicket::EnCours)->create(['application_id' => $this->crm->id, 'type' => TypeTicket::Nouveaute]);                                   // CRM-2
    Ticket::factory()->statut(StatutTicket::Fait)->create(['application_id' => $this->crm->id, 'type' => TypeTicket::Bug]);                                              // CRM-3
    Ticket::factory()->statut(StatutTicket::AFaire)->create(['application_id' => $this->guides->id, 'type' => TypeTicket::Bug]);                                       // GUI-1
    connecte('membre');

    expect(references($this->getJson('/api/v1/tickets?application=GUIDES')))->toBe(['GUI-1']);
    expect(references($this->getJson('/api/v1/tickets?statut=en_cours,fait&sort=reference')))->toBe(['CRM-2', 'CRM-3']);
    expect(references($this->getJson('/api/v1/tickets?statut[]=en_cours&statut[]=fait&sort=reference')))->toBe(['CRM-2', 'CRM-3']);
    expect(references($this->getJson('/api/v1/tickets?type=bug&application=CRM&sort=reference')))->toBe(['CRM-1', 'CRM-3']);
    expect(references($this->getJson('/api/v1/tickets?priorite=haute')))->toBe(['CRM-1']);
    expect(references($this->getJson('/api/v1/tickets?ouverts=1&application=CRM&sort=reference')))->toBe(['CRM-1', 'CRM-2']);
});

it('filtre par assigné (ou « aucun ») et par catégorie, sous-catégories comprises', function () {
    $tom = Utilisateur::factory()->create();
    $parent = Categorie::factory()->create(['application_id' => $this->crm->id]);
    $sous = Categorie::factory()->sousCategorieDe($parent)->create();
    Ticket::factory()->create(['application_id' => $this->crm->id, 'assigne_id' => $tom->id, 'categorie_id' => $parent->id]); // CRM-1
    Ticket::factory()->create(['application_id' => $this->crm->id, 'categorie_id' => $sous->id]);                           // CRM-2
    Ticket::factory()->create(['application_id' => $this->crm->id]);                                                        // CRM-3
    connecte('membre');

    expect(references($this->getJson("/api/v1/tickets?assigne={$tom->id}")))->toBe(['CRM-1']);
    expect(references($this->getJson('/api/v1/tickets?assigne=aucun&sort=reference')))->toBe(['CRM-2', 'CRM-3']);
    expect(references($this->getJson("/api/v1/tickets?categorie={$parent->id}&sort=reference")))->toBe(['CRM-1', 'CRM-2']);
    expect(references($this->getJson("/api/v1/tickets?categorie={$sous->id}")))->toBe(['CRM-2']);
});

it('cherche dans la référence, le titre et la description', function () {
    Ticket::factory()->create(['application_id' => $this->crm->id, 'titre' => 'Export des contacts', 'description' => 'rien']);   // CRM-1
    Ticket::factory()->create(['application_id' => $this->crm->id, 'titre' => 'Autre', 'description' => 'Problème d\'export']);   // CRM-2
    Ticket::factory()->create(['application_id' => $this->crm->id, 'titre' => 'Sans rapport', 'description' => null]);          // CRM-3
    connecte('membre');

    expect(references($this->getJson('/api/v1/tickets?q=export&sort=reference')))->toBe(['CRM-1', 'CRM-2']);
    expect(references($this->getJson('/api/v1/tickets?q=CRM-3')))->toBe(['CRM-3']);
    expect(references($this->getJson('/api/v1/tickets?q=%25')))->toBe([]);
});

it('trie par date de création décroissante par défaut, et selon « sort »', function () {
    $this->travelTo('2026-11-01');
    Ticket::factory()->create(['application_id' => $this->crm->id, 'priorite' => PrioriteTicket::Haute, 'estimation_heures' => 1]);   // CRM-1
    $this->travelTo('2026-11-02');
    Ticket::factory()->create(['application_id' => $this->crm->id, 'priorite' => PrioriteTicket::Basse, 'estimation_heures' => 8]);   // CRM-2
    $this->travelTo('2026-11-03');
    Ticket::factory()->create(['application_id' => $this->crm->id, 'priorite' => PrioriteTicket::Normale, 'estimation_heures' => 3]); // CRM-3
    connecte('membre');

    expect(references($this->getJson('/api/v1/tickets')))->toBe(['CRM-3', 'CRM-2', 'CRM-1']);
    expect(references($this->getJson('/api/v1/tickets?sort=-priorite')))->toBe(['CRM-1', 'CRM-3', 'CRM-2']);
    expect(references($this->getJson('/api/v1/tickets?sort=estimation_heures')))->toBe(['CRM-1', 'CRM-3', 'CRM-2']);
});

it('trie les références par numéro (CRM-9 avant CRM-10)', function () {
    $this->crm->forceFill(['dernier_numero' => 8])->save();
    Ticket::factory()->count(2)->create(['application_id' => $this->crm->id]);
    connecte('membre');

    expect(references($this->getJson('/api/v1/tickets?sort=reference')))->toBe(['CRM-9', 'CRM-10']);
});

it('exclut les tickets supprimés', function () {
    Ticket::factory()->create(['application_id' => $this->crm->id]);
    Ticket::factory()->create(['application_id' => $this->crm->id])->delete();
    connecte('membre');

    expect(references($this->getJson('/api/v1/tickets')))->toBe(['CRM-1']);
    $this->getJson('/api/v1/tickets/CRM-2')->assertNotFound();
});

it('donne le détail complet d\'un ticket', function () {
    Ticket::factory()->create(['application_id' => $this->crm->id, 'titre' => 'Détail']);
    connecte('lecteur');

    $this->getJson('/api/v1/tickets/CRM-1')
        ->assertOk()
        ->assertJsonPath('data.titre', 'Détail')
        ->assertJsonStructure(['data' => [
            'reference', 'titre', 'description', 'type', 'priorite', 'estimation_heures', 'statut', 'statut_public',
            'position', 'application' => ['code', 'nom'], 'categorie', 'assigne', 'createur_type', 'source',
            'demandeur' => ['id', 'nom', 'email'], 'termine_le', 'created_at', 'updated_at',
        ]]);
});

it('ouvre la liste au lecteur et aux services « tickets:read », pas aux autres services', function () {
    Ticket::factory()->create(['application_id' => $this->crm->id]);

    connecte('lecteur');
    $this->getJson('/api/v1/tickets')->assertOk();
});

it('ouvre la lecture complète à un service avec « tickets:read »', function () {
    Ticket::factory()->create(['application_id' => $this->crm->id]);
    commeService([Ability::TicketsRead]);

    $this->getJson('/api/v1/tickets')->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/tickets/CRM-1')->assertOk();
});

it('refuse la lecture complète à un service sans « tickets:read »', function () {
    Ticket::factory()->create(['application_id' => $this->crm->id]);
    commeService([Ability::TicketsCreate, Ability::TicketsReadOwn, Ability::CommentsCreate]);

    $this->getJson('/api/v1/tickets')->assertForbidden();
    $this->getJson('/api/v1/tickets/CRM-1')->assertForbidden();
});

it('charge les relations sans requêtes N+1', function () {
    $tom = Utilisateur::factory()->create();
    $categorie = Categorie::factory()->create(['application_id' => $this->crm->id]);
    Ticket::factory()->count(20)->create(['application_id' => $this->crm->id, 'assigne_id' => $tom->id, 'categorie_id' => $categorie->id]);
    connecte('membre');

    DB::enableQueryLog();
    $this->getJson('/api/v1/tickets')->assertOk();

    expect(count(DB::getQueryLog()))->toBeLessThan(12);
});
