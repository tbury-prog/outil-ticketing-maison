<?php

use App\Enums\StatutTicket;
use App\Models\Ticket;
use Carbon\CarbonImmutable;

// GET /stats — § 10. Jeu de test daté : « aujourd'hui » = 10/12/2026 à Paris.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00:00', 'Europe/Paris'));
    $this->crm = application('CRM');
    $this->guides = application('GUIDES', 'GUI');
});

/** Crée un ticket à une date (heure de Paris) et, s'il est fermé, terminé à une autre. */
function ticketDate(string $creation, StatutTicket $statut = StatutTicket::AFaire, ?string $fin = null, array $attributs = []): Ticket
{
    // Les dates sont enregistrées en UTC, comme celles de l'application.
    return Ticket::factory()->create($attributs + [
        'application_id' => test()->crm->id,
        'statut' => $statut,
        'created_at' => CarbonImmutable::parse($creation, 'Europe/Paris')->utc(),
        'termine_le' => $fin ? CarbonImmutable::parse($fin, 'Europe/Paris')->utc() : null,
    ]);
}

it('compte les tickets ouverts, dont ceux à trier', function () {
    ticketDate('2026-12-01', StatutTicket::ATrier);
    ticketDate('2026-12-01', StatutTicket::ATrier);
    ticketDate('2026-12-01', StatutTicket::EnCours);
    ticketDate('2026-12-01', StatutTicket::EnTest);
    ticketDate('2026-12-01', StatutTicket::Fait, '2026-12-02');
    ticketDate('2026-12-01', StatutTicket::Refuse, '2026-12-02');
    ticketDate('2026-12-01', StatutTicket::AFaire)->delete();
    connecte('lecteur');

    $this->getJson('/api/v1/stats')
        ->assertOk()
        ->assertJsonPath('data.ouverts', ['total' => 4, 'a_trier' => 2]);
});

it('compte les tickets faits ce mois-ci et le mois précédent, sans les refusés', function () {
    ticketDate('2026-10-01', StatutTicket::Fait, '2026-12-01 00:30');   // décembre à Paris
    ticketDate('2026-10-01', StatutTicket::Fait, '2026-12-09');
    ticketDate('2026-10-01', StatutTicket::Refuse, '2026-12-09');
    ticketDate('2026-10-01', StatutTicket::Fait, '2026-11-30 23:30');   // novembre à Paris
    ticketDate('2026-10-01', StatutTicket::Fait, '2026-10-31');
    connecte('membre');

    $this->getJson('/api/v1/stats')
        ->assertJsonPath('data.termines_ce_mois', ['total' => 2, 'mois_precedent' => 1]);
});

it('calcule le délai moyen de traitement des tickets faits pendant la période', function () {
    ticketDate('2026-11-01 08:00', StatutTicket::Fait, '2026-11-04 08:00');          // 3 j
    ticketDate('2026-11-01 08:00', StatutTicket::Fait, '2026-11-11 20:00');          // 10,5 j
    ticketDate('2026-11-01 08:00', StatutTicket::Refuse, '2026-11-30 08:00');        // refusé : exclu
    ticketDate('2026-01-01 08:00', StatutTicket::Fait, '2026-03-01 08:00');          // hors période
    connecte('membre');

    $this->getJson('/api/v1/stats')->assertJsonPath('data.delai_moyen_jours', 6.8);
    $this->getJson('/api/v1/stats?du=2026-12-01&au=2026-12-10')->assertJsonPath('data.delai_moyen_jours', null);
});

it('donne le temps estimé restant et le nombre de tickets non estimés', function () {
    ticketDate('2026-12-01', StatutTicket::AFaire, null, ['estimation_heures' => 2.5]);
    ticketDate('2026-12-01', StatutTicket::EnCours, null, ['estimation_heures' => 4]);
    ticketDate('2026-12-01', StatutTicket::EnCours, null, ['estimation_heures' => null]);
    ticketDate('2026-12-01', StatutTicket::Fait, '2026-12-02', ['estimation_heures' => 10]);
    connecte('membre');

    $this->getJson('/api/v1/stats')
        ->assertJsonPath('data.temps_restant', ['heures' => 6.5, 'non_estimes' => 1]);
});

it('donne les tickets créés et faits, mois par mois, sur les 6 derniers mois par défaut', function () {
    ticketDate('2026-06-30 12:00');                                       // avant la période
    ticketDate('2026-07-01 00:30');                                       // juillet à Paris (30/06 en UTC)
    ticketDate('2026-07-15', StatutTicket::Fait, '2026-08-02');
    ticketDate('2026-09-10', StatutTicket::Refuse, '2026-09-11');         // refusé : pas « terminé »
    ticketDate('2026-12-10 09:00', StatutTicket::Fait, '2026-12-10 09:30');
    connecte('membre');

    $this->getJson('/api/v1/stats')
        ->assertJsonPath('data.periode', ['du' => '2026-07-01', 'au' => '2026-12-10'])
        ->assertJsonPath('data.par_mois', [
            ['mois' => '2026-07', 'crees' => 2, 'termines' => 0],
            ['mois' => '2026-08', 'crees' => 0, 'termines' => 1],
            ['mois' => '2026-09', 'crees' => 1, 'termines' => 0],
            ['mois' => '2026-10', 'crees' => 0, 'termines' => 0],
            ['mois' => '2026-11', 'crees' => 0, 'termines' => 0],
            ['mois' => '2026-12', 'crees' => 1, 'termines' => 1],
        ]);
});

it('accepte une période personnalisée', function () {
    ticketDate('2026-03-15');
    connecte('membre');

    $this->getJson('/api/v1/stats?du=2026-02-10&au=2026-04-05')
        ->assertJsonPath('data.par_mois.*.mois', ['2026-02', '2026-03', '2026-04'])
        ->assertJsonPath('data.par_mois.1.crees', 1);
});

it('répartit les tickets ouverts par application et par type', function () {
    application('ANCIENNE', 'ANC', active: false);
    ticketDate('2026-12-01', StatutTicket::AFaire, null, ['type' => 'bug']);
    ticketDate('2026-12-01', StatutTicket::AFaire, null, ['type' => 'bug']);
    ticketDate('2026-12-01', StatutTicket::AFaire, null, ['type' => 'nouveaute', 'application_id' => $this->guides->id]);
    ticketDate('2026-12-01', StatutTicket::Fait, '2026-12-02', ['type' => 'amelioration']);
    connecte('membre');

    $this->getJson('/api/v1/stats')
        ->assertJsonPath('data.repartition.par_application', [
            ['code' => 'CRM', 'nom' => 'Application CRM', 'total' => 2],
            ['code' => 'GUIDES', 'nom' => 'Application GUIDES', 'total' => 1],
        ])
        ->assertJsonPath('data.repartition.par_type', [
            ['type' => 'bug', 'libelle' => 'Bug', 'couleur' => '#DC2626', 'total' => 2],
            ['type' => 'amelioration', 'libelle' => 'Amélioration', 'couleur' => '#2563EB', 'total' => 0],
            ['type' => 'nouveaute', 'libelle' => 'Nouvelle fonctionnalité', 'couleur' => '#059669', 'total' => 1],
        ]);
});

it('liste les 5 tickets ouverts les plus anciens, avec leur âge en jours', function () {
    ticketDate('2026-10-23 10:00');
    foreach (['2026-11-01', '2026-11-05', '2026-11-20', '2026-11-25', '2026-12-01'] as $date) {
        ticketDate($date);
    }
    ticketDate('2026-01-01', StatutTicket::Fait, '2026-01-02');
    connecte('membre');

    $reponse = $this->getJson('/api/v1/stats')->assertJsonCount(5, 'data.plus_anciens');

    expect($reponse->json('data.plus_anciens.0'))->toMatchArray([
        'reference' => 'CRM-1',
        'statut' => 'a_faire',
        'age_jours' => 48,
    ]);
    expect($reponse->json('data.plus_anciens.*.reference'))->not->toContain('CRM-6');
});

it('filtre tous les indicateurs par application', function () {
    ticketDate('2026-12-01');
    ticketDate('2026-12-01', StatutTicket::AFaire, null, ['application_id' => $this->guides->id]);
    connecte('membre');

    $this->getJson('/api/v1/stats?application=GUIDES')
        ->assertJsonPath('data.application', 'GUIDES')
        ->assertJsonPath('data.ouverts.total', 1)
        ->assertJsonPath('data.par_mois.5.crees', 1)
        ->assertJsonPath('data.repartition.par_application', [['code' => 'GUIDES', 'nom' => 'Application GUIDES', 'total' => 1]])
        ->assertJsonPath('data.plus_anciens.0.reference', 'GUI-1');
});

it('valide la période et l\'application', function () {
    connecte('membre');

    $this->getJson('/api/v1/stats?du=2026-12-10&au=2026-12-01')->assertJsonValidationErrors('au');
    $this->getJson('/api/v1/stats?du=10/12/2026')->assertJsonValidationErrors('du');
    $this->getJson('/api/v1/stats?du=2023-01-01&au=2026-01-01')->assertJsonValidationErrors('au');
    $this->getJson('/api/v1/stats?application=INCONNUE')->assertJsonValidationErrors('application');
});

it('ouvre les statistiques à toute l\'équipe, lecteur compris', function () {
    $this->getJson('/api/v1/stats')->assertUnauthorized();

    connecte('lecteur');
    $this->getJson('/api/v1/stats')->assertOk();
});

it('ferme les statistiques aux services', function () {
    commeService(toutesLesAbilities());

    $this->getJson('/api/v1/stats')->assertForbidden();
});
