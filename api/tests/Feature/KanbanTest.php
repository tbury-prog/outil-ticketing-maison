<?php

use App\Enums\StatutTicket;
use App\Models\Historique;
use App\Models\Ticket;

// PATCH /tickets/{ref}/position — § 12.1

beforeEach(function () {
    $this->crm = application('CRM');
    // Colonne « a_faire » : CRM-1 (0), CRM-2 (1), CRM-3 (2). Colonne « en_test » : CRM-4 (0), CRM-5 (1).
    foreach ([[StatutTicket::AFaire, 0], [StatutTicket::AFaire, 1], [StatutTicket::AFaire, 2], [StatutTicket::EnTest, 0], [StatutTicket::EnTest, 1]] as [$statut, $position]) {
        Ticket::factory()->statut($statut)->create(['application_id' => $this->crm->id, 'position' => $position]);
    }
    connecte('membre');
});

function colonne(StatutTicket $statut): array
{
    return Ticket::where('statut', $statut)->orderBy('position')->orderBy('id')->pluck('reference')->all();
}

it('déplace une carte dans une autre colonne, à la position demandée', function () {
    $this->patchJson('/api/v1/tickets/CRM-1/position', ['statut' => 'en_test', 'position' => 1])
        ->assertOk()
        ->assertJsonPath('data.statut', 'en_test')
        ->assertJsonPath('data.position', 1);

    expect(colonne(StatutTicket::EnTest))->toBe(['CRM-4', 'CRM-1', 'CRM-5'])
        ->and(colonne(StatutTicket::AFaire))->toBe(['CRM-2', 'CRM-3']);
});

it('réordonne une carte à l\'intérieur de sa colonne', function () {
    $this->patchJson('/api/v1/tickets/CRM-3/position', ['statut' => 'a_faire', 'position' => 0])->assertOk();

    expect(colonne(StatutTicket::AFaire))->toBe(['CRM-3', 'CRM-1', 'CRM-2']);
});

it('historise le changement de statut mais pas la position', function () {
    $this->patchJson('/api/v1/tickets/CRM-1/position', ['statut' => 'a_faire', 'position' => 5])->assertOk();
    expect(Historique::count())->toBe(0);

    $this->patchJson('/api/v1/tickets/CRM-1/position', ['statut' => 'en_test', 'position' => 0])->assertOk();
    expect(Historique::sole())->champ->toBe('statut')->ancienne_valeur->toBe('a_faire')->nouvelle_valeur->toBe('en_test');
});

it('ne modifie pas la date de mise à jour des cartes décalées', function () {
    $this->travel(1)->hours();
    $avant = Ticket::where('reference', 'CRM-4')->value('updated_at');

    $this->patchJson('/api/v1/tickets/CRM-1/position', ['statut' => 'en_test', 'position' => 0])->assertOk();

    expect(Ticket::where('reference', 'CRM-4')->value('updated_at'))->toEqual($avant);
});

it('exige le commentaire public quand on dépose une carte dans « Refusé »', function () {
    $this->patchJson('/api/v1/tickets/CRM-1/position', ['statut' => 'refuse', 'position' => 0])
        ->assertJsonValidationErrors('commentaire_refus');

    $this->patchJson('/api/v1/tickets/CRM-1/position', ['statut' => 'refuse', 'position' => 0, 'commentaire_refus' => 'Doublon de CRM-2.'])
        ->assertOk()->assertJsonPath('data.statut', 'refuse');
    expect(Ticket::where('reference', 'CRM-1')->first()->termine_le)->not->toBeNull();
});

it('valide le statut et la position', function () {
    $this->patchJson('/api/v1/tickets/CRM-1/position', ['statut' => 'inconnu', 'position' => -1])
        ->assertJsonValidationErrors(['statut', 'position']);
});

it('refuse le lecteur', function () {
    connecte('lecteur');
    $this->patchJson('/api/v1/tickets/CRM-1/position', ['statut' => 'en_test', 'position' => 0])->assertForbidden();
});
