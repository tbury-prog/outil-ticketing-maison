<?php

use App\Enums\Ability;
use App\Enums\EvenementWebhook;
use App\Enums\StatutTicket;
use App\Jobs\EnvoyerWebhook;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\Webhook;
use App\Models\WebhookLivraison;
use Illuminate\Support\Facades\Queue;

// Choix des webhooks et charges utiles — § 9

beforeEach(function () {
    Queue::fake();
    $this->crm = application('CRM');
    $this->serviceCrm = Service::factory()->create(['nom' => 'CRM', 'source' => 'crm']);
    $this->serviceGuides = Service::factory()->create(['nom' => 'Guides', 'source' => 'guides']);
});

/** Authentifie le service CRM du jeu de test (création de tickets dans CRM). */
function commeServiceCrm(): void
{
    test()->serviceCrm->update(['application_defaut_id' => test()->crm->id]);
    test()->withToken(test()->serviceCrm->createToken('test', [Ability::TicketsCreate->value])->plainTextToken);
}

function livraisonsDe(Webhook $webhook): array
{
    return WebhookLivraison::where('webhook_id', $webhook->id)->get()->all();
}

it('journalise et met en file un envoi par webhook concerné', function () {
    $tous = Webhook::factory()->create();
    $crm = Webhook::factory()->create(['service_id' => $this->serviceCrm->id]);
    $guides = Webhook::factory()->create(['service_id' => $this->serviceGuides->id]);
    $inactif = Webhook::factory()->create(['actif' => false]);
    commeServiceCrm();

    $this->postJson('/api/v1/tickets', [
        'titre' => 'Erreur 500', 'type' => 'bug',
        'demandeur' => ['id' => '1234', 'nom' => 'Marie Dupont'],
    ])->assertCreated();

    expect(livraisonsDe($tous))->toHaveCount(1)
        ->and(livraisonsDe($crm))->toHaveCount(1)
        ->and(livraisonsDe($guides))->toHaveCount(0)
        ->and(livraisonsDe($inactif))->toHaveCount(0);
    Queue::assertPushed(EnvoyerWebhook::class, 2);
});

it('n\'envoie aux webhooks d\'un service que les tickets de sa source', function () {
    $crm = Webhook::factory()->create(['service_id' => $this->serviceCrm->id]);
    connecte('membre');

    $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'Créé par l\'équipe', 'type' => 'bug'])->assertCreated();

    expect(livraisonsDe($crm))->toHaveCount(0);
});

it('ignore les événements que le webhook n\'écoute pas', function () {
    $webhook = Webhook::factory()->create(['evenements' => [EvenementWebhook::StatutChange->value]]);
    connecte('membre');

    $reference = $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'Test', 'type' => 'bug'])->json('data.reference');
    expect(livraisonsDe($webhook))->toHaveCount(0);

    $this->patchJson("/api/v1/tickets/{$reference}", ['statut' => 'en_cours'])->assertOk();
    expect(livraisonsDe($webhook))->toHaveCount(1);
});

it('ignore les webhooks d\'un service désactivé', function () {
    $webhook = Webhook::factory()->create(['service_id' => $this->serviceCrm->id]);
    $this->serviceCrm->update(['actif' => false]);
    $ticket = Ticket::factory()->deSource('crm', '1234')->create(['application_id' => $this->crm->id]);
    connecte('membre');

    $this->patchJson("/api/v1/tickets/{$ticket->reference}", ['statut' => 'en_cours'])->assertOk();

    expect(livraisonsDe($webhook))->toHaveCount(0);
});

it('décrit un ticket créé', function () {
    $this->travelTo(now()->setDate(2026, 12, 10)->setTime(9, 0));
    $webhook = Webhook::factory()->create();
    commeServiceCrm();

    $this->postJson('/api/v1/tickets', [
        'titre' => 'Erreur 500', 'type' => 'bug', 'demandeur' => ['id' => '1234', 'nom' => 'Marie'],
    ]);

    expect(livraisonsDe($webhook)[0]->payload)->toEqual([
        'evenement' => 'ticket.cree',
        'date' => '2026-12-10T09:00:00Z',
        'data' => [
            'reference' => 'CRM-1',
            'source' => 'crm',
            'demandeur_externe_id' => '1234',
            'statut' => 'a_trier',
            'statut_public' => 'recue',
            'application' => 'CRM',
            'titre' => 'Erreur 500',
            'type' => 'bug',
            'created_at' => '2026-12-10T09:00:00Z',
        ],
    ]);
});

it('décrit un changement de statut, interne et public, avec l\'ancien statut (§ 9)', function () {
    $webhook = Webhook::factory()->create();
    $ticket = Ticket::factory()->deSource('crm', '1234')->statut(StatutTicket::EnTest)->create(['application_id' => $this->crm->id]);
    connecte('membre');

    $this->patchJson("/api/v1/tickets/{$ticket->reference}/position", ['statut' => 'fait', 'position' => 0])->assertOk();

    $livraison = livraisonsDe($webhook)[0];
    expect($livraison->evenement)->toBe('ticket.statut_change');
    expect($livraison->payload['data'])->toEqual([
        'reference' => $ticket->reference,
        'source' => 'crm',
        'demandeur_externe_id' => '1234',
        'statut' => 'fait',
        'statut_public' => 'livree',
        'ancien_statut' => 'en_test',
        'ancien_statut_public' => 'en_cours',
    ]);
});

it('décrit un commentaire public, signé « Équipe », et rien pour un commentaire interne', function () {
    $webhook = Webhook::factory()->create();
    $ticket = Ticket::factory()->deSource('crm', '1234')->create(['application_id' => $this->crm->id]);
    connecte('membre');

    $this->postJson("/api/v1/tickets/{$ticket->reference}/commentaires", ['texte' => 'Note interne'])->assertCreated();
    expect(livraisonsDe($webhook))->toHaveCount(0);

    $this->postJson("/api/v1/tickets/{$ticket->reference}/commentaires", ['texte' => 'Livré demain.', 'visibilite' => 'publique'])->assertCreated();

    $data = livraisonsDe($webhook)[0]->payload['data'];
    expect($data['commentaire'])->toMatchArray(['auteur' => 'Équipe', 'texte' => 'Livré demain.'])
        ->and($data['reference'])->toBe($ticket->reference)
        ->and($data['statut_public'])->toBe('prise_en_compte');
});

it('n\'envoie rien si la création échoue (événement après validation de la transaction)', function () {
    $webhook = Webhook::factory()->create();
    connecte('membre');

    $this->postJson('/api/v1/tickets', ['application' => 'INCONNUE', 'titre' => 'Test', 'type' => 'bug'])->assertUnprocessable();

    expect(livraisonsDe($webhook))->toHaveCount(0);
});
