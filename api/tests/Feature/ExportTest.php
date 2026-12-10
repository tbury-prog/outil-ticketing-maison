<?php

use App\Enums\PrioriteTicket;
use App\Enums\StatutTicket;
use App\Enums\TypeTicket;
use App\Models\Categorie;
use App\Models\Ticket;
use App\Models\Utilisateur;
use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// GET /export.xlsx — § 11

beforeEach(function () {
    $this->crm = application('CRM');
    $this->guides = application('GUIDES', 'GUI');
});

/** Télécharge l'export et ouvre sa première feuille. */
function feuilleExport(string $url = '/api/v1/export.xlsx'): Worksheet
{
    $reponse = test()->get($url)->assertOk();

    return IOFactory::load($reponse->baseResponse->getFile()->getPathname())->getActiveSheet();
}

/** @return list<list<mixed>> lignes de la feuille, en-tête compris */
function lignes(Worksheet $feuille): array
{
    return $feuille->toArray(null, false, false);
}

it('exporte toutes les colonnes du § 11, en-tête figé avec filtres automatiques', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-08 08:30:00', 'UTC'));
    $parent = Categorie::factory()->create(['application_id' => $this->crm->id, 'nom' => 'Entreprises']);
    $fiche = Categorie::factory()->sousCategorieDe($parent)->create(['nom' => 'Fiche']);
    $tom = Utilisateur::factory()->create(['nom' => 'Tom Bury']);
    Ticket::factory()->create([
        'application_id' => $this->crm->id,
        'categorie_id' => $fiche->id,
        'titre' => 'SIRET obligatoire',
        'description' => "Ligne 1\nLigne 2",
        'type' => TypeTicket::Amelioration,
        'priorite' => PrioriteTicket::Haute,
        'estimation_heures' => 2.5,
        'statut' => StatutTicket::Fait,
        'assigne_id' => $tom->id,
        'demandeur_nom' => 'Tuteur',
        'termine_le' => now(),
    ]);
    connecte('lecteur');

    $feuille = feuilleExport();
    [$entete, $ligne] = lignes($feuille);

    expect($entete)->toBe([
        'Référence', 'Titre', 'Application', 'Catégorie', 'Sous-catégorie', 'Type', 'Priorité',
        'Estimation (h)', 'Statut', 'Assigné', 'Demandeur', 'Source', 'Créé le', 'Mis à jour le',
        'Terminé le', 'Description',
    ]);
    expect(array_slice($ligne, 0, 12))->toBe([
        'CRM-1', 'SIRET obligatoire', 'Application CRM', 'Entreprises', 'Fiche', 'Amélioration', 'Haute',
        2.5, 'Fait', 'Tom Bury', 'Tuteur', 'Équipe',
    ]);
    expect($ligne[15])->toBe("Ligne 1\nLigne 2");

    // Estimation en nombre, dates Excel à l'heure de Paris, format français.
    expect($feuille->getCell('H2')->getValue())->toBeFloat();
    expect(Date::excelToDateTimeObject($feuille->getCell('M2')->getValue())->format('Y-m-d H:i'))->toBe('2026-12-08 09:30');
    expect($feuille->getStyle('M2')->getNumberFormat()->getFormatCode())->toBe('dd/mm/yyyy hh:mm');
    expect($feuille->getFreezePane())->toBe('A2');
    expect($feuille->getAutoFilter()->getRange())->toBe('A1:P2');
});

it('nomme le fichier tickets_AAAA-MM-JJ.xlsx, à la date de Paris', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-31 23:30:00', 'UTC'));
    connecte('membre');

    $this->get('/api/v1/export.xlsx')
        ->assertOk()
        ->assertDownload('tickets_2027-01-01.xlsx');
});

it('reprend les filtres et le tri de la liste, sans pagination', function () {
    Ticket::factory()->count(3)->create(['application_id' => $this->crm->id, 'type' => TypeTicket::Bug]);
    Ticket::factory()->create(['application_id' => $this->crm->id, 'type' => TypeTicket::Bug, 'statut' => StatutTicket::Fait]);
    Ticket::factory()->create(['application_id' => $this->crm->id, 'type' => TypeTicket::Nouveaute]);
    Ticket::factory()->create(['application_id' => $this->guides->id, 'type' => TypeTicket::Bug]);
    Ticket::factory()->create(['application_id' => $this->crm->id, 'type' => TypeTicket::Bug])->delete();
    connecte('membre');

    $lignes = lignes(feuilleExport('/api/v1/export.xlsx?application=CRM&type=bug&ouverts=1&sort=reference&per_page=1'));

    expect(array_column(array_slice($lignes, 1), 0))->toBe(['CRM-1', 'CRM-2', 'CRM-3']);
});

it('se limite aux colonnes demandées, dans l\'ordre du § 11, avec la référence et le titre', function () {
    Ticket::factory()->create(['application_id' => $this->crm->id, 'estimation_heures' => null]);
    connecte('membre');

    $feuille = feuilleExport('/api/v1/export.xlsx?colonnes=statut,estimation');
    [$entete, $ligne] = lignes($feuille);

    expect($entete)->toBe(['Référence', 'Titre', 'Estimation (h)', 'Statut']);
    expect($ligne[2])->toBeNull();
    expect($feuille->getAutoFilter()->getRange())->toBe('A1:D2');
});

it('refuse une colonne inconnue', function () {
    connecte('membre');

    $this->getJson('/api/v1/export.xlsx?colonnes=statut,mot_de_passe')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('colonnes.1');
});

it('exporte une liste vide avec son en-tête', function () {
    connecte('membre');

    expect(lignes(feuilleExport()))->toHaveCount(1);
});

it('ferme l\'export aux visiteurs et aux services', function () {
    $this->getJson('/api/v1/export.xlsx')->assertUnauthorized();

    commeService(toutesLesAbilities());
    $this->getJson('/api/v1/export.xlsx')->assertForbidden();
});
