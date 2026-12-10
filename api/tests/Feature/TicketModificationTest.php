<?php

use App\Enums\StatutTicket;
use App\Events\StatutChange;
use App\Models\Categorie;
use App\Models\Historique;
use App\Models\Ticket;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\Event;

// PATCH /tickets/{ref} — § 6.1 et § 6.5

beforeEach(function () {
    $this->crm = application('CRM');
    $this->ticket = Ticket::factory()->create([
        'application_id' => $this->crm->id,
        'titre' => 'Ancien titre',
        'priorite' => 'normale',
        'statut' => StatutTicket::AFaire,
    ]);
});

it('modifie plusieurs champs et historise chacun avec auteur, ancienne et nouvelle valeur', function () {
    $moi = connecte('membre', ['nom' => 'Tom Bury']);
    $tuteur = Utilisateur::factory()->create(['nom' => 'Le Tuteur']);
    $categorie = Categorie::factory()->create(['application_id' => $this->crm->id, 'nom' => 'Contacts']);

    $this->patchJson('/api/v1/tickets/CRM-1', [
        'titre' => 'Nouveau titre',
        'priorite' => 'haute',
        'estimation_heures' => 2.5,
        'assigne_id' => $tuteur->id,
        'categorie_id' => $categorie->id,
    ])->assertOk()->assertJsonPath('data.titre', 'Nouveau titre');

    $lignes = Historique::where('action', 'modification')->get()->keyBy('champ');
    expect($lignes->keys()->sort()->values()->all())->toBe(['assigne', 'categorie', 'estimation_heures', 'priorite', 'titre']);
    expect($lignes['titre'])->ancienne_valeur->toBe('Ancien titre')->nouvelle_valeur->toBe('Nouveau titre')
        ->auteur_nom->toBe('Tom Bury')->auteur_id->toBe($moi->id);
    expect($lignes['priorite'])->ancienne_valeur->toBe('normale')->nouvelle_valeur->toBe('haute');
    expect($lignes['estimation_heures'])->ancienne_valeur->toBeNull()->nouvelle_valeur->toBe('2.5');
    expect($lignes['assigne'])->ancienne_valeur->toBeNull()->nouvelle_valeur->toBe('Le Tuteur');
    expect($lignes['categorie'])->nouvelle_valeur->toBe('Contacts');
});

it('n\'historise rien quand aucune valeur ne change', function () {
    connecte('membre');

    $this->patchJson('/api/v1/tickets/CRM-1', ['titre' => 'Ancien titre', 'priorite' => 'normale'])->assertOk();

    expect(Historique::count())->toBe(0);
});

it('historise l\'application par son code et la sous-catégorie avec son parent', function () {
    $guides = application('GUIDES', 'GUI');
    $parent = Categorie::factory()->create(['application_id' => $guides->id, 'nom' => 'Contenus']);
    $sous = Categorie::factory()->sousCategorieDe($parent)->create(['nom' => 'Itinéraires']);
    connecte('membre');

    $this->patchJson('/api/v1/tickets/CRM-1', ['application' => 'GUIDES', 'categorie_id' => $sous->id])->assertOk();

    $lignes = Historique::all()->keyBy('champ');
    expect($lignes['application'])->ancienne_valeur->toBe('CRM')->nouvelle_valeur->toBe('GUIDES');
    expect($lignes['categorie'])->nouvelle_valeur->toBe('Contenus › Itinéraires');
});

it('refuse un changement d\'application qui rendrait la catégorie incohérente', function () {
    application('GUIDES', 'GUI');
    $categorieCrm = Categorie::factory()->create(['application_id' => $this->crm->id]);
    $this->ticket->forceFill(['categorie_id' => $categorieCrm->id])->save();
    connecte('membre');

    $this->patchJson('/api/v1/tickets/CRM-1', ['application' => 'GUIDES'])->assertJsonValidationErrors('application');
    $this->patchJson('/api/v1/tickets/CRM-1', ['application' => 'GUIDES', 'categorie_id' => null])->assertOk();
});

describe('statuts (§ 6.1)', function () {
    beforeEach(fn () => connecte('membre'));

    it('autorise toutes les transitions', function (StatutTicket $depart, string $arrivee) {
        $this->ticket->forceFill(['statut' => $depart])->save();

        $this->patchJson('/api/v1/tickets/CRM-1', ['statut' => $arrivee, 'commentaire_refus' => 'Raison.'])
            ->assertOk()->assertJsonPath('data.statut', $arrivee);
    })->with([
        [StatutTicket::ATrier, 'fait'],
        [StatutTicket::Fait, 'a_trier'],
        [StatutTicket::EnTest, 'a_faire'],
        [StatutTicket::Refuse, 'en_cours'],
        [StatutTicket::AFaire, 'refuse'],
    ]);

    it('fixe termine_le au passage à « fait » et l\'efface à la réouverture', function () {
        $this->travelTo('2026-12-01 10:00:00');
        $this->patchJson('/api/v1/tickets/CRM-1', ['statut' => 'fait'])
            ->assertJsonPath('data.termine_le', '2026-12-01T10:00:00Z')
            ->assertJsonPath('data.statut_public', 'livree');

        $this->patchJson('/api/v1/tickets/CRM-1', ['statut' => 'en_cours'])->assertJsonPath('data.termine_le', null);
    });

    it('exige un commentaire public pour passer en « refuse » et le crée', function () {
        $this->patchJson('/api/v1/tickets/CRM-1', ['statut' => 'refuse'])
            ->assertStatus(422)->assertJsonValidationErrors('commentaire_refus');
        expect($this->ticket->refresh()->statut)->toBe(StatutTicket::AFaire);

        $this->patchJson('/api/v1/tickets/CRM-1', ['statut' => 'refuse', 'commentaire_refus' => 'Déjà possible via les filtres.'])
            ->assertOk()
            ->assertJsonPath('data.statut', 'refuse')
            ->assertJsonPath('data.statut_public', 'non_retenue');

        $ticket = $this->ticket->refresh();
        expect($ticket->termine_le)->not->toBeNull();
        expect($ticket->commentaires()->sole())->texte->toBe('Déjà possible via les filtres.')->visibilite->value->toBe('publique');
        expect(Historique::pluck('action')->all())->toBe(['modification', 'commentaire']);
    });

    it('n\'exige pas de commentaire si le ticket est déjà refusé', function () {
        $this->ticket->forceFill(['statut' => StatutTicket::Refuse])->save();

        $this->patchJson('/api/v1/tickets/CRM-1', ['statut' => 'refuse', 'titre' => 'Autre'])->assertOk();
    });

    it('déclenche l\'événement StatutChange avec l\'ancien et le nouveau statut', function () {
        Event::fake([StatutChange::class]);

        $this->patchJson('/api/v1/tickets/CRM-1', ['statut' => 'en_test'])->assertOk();

        Event::assertDispatched(StatutChange::class, fn ($e) => $e->ancienStatut === StatutTicket::AFaire && $e->nouveauStatut === StatutTicket::EnTest);
    });

    it('place le ticket en bas de sa nouvelle colonne', function () {
        Ticket::factory()->statut(StatutTicket::EnCours)->create(['application_id' => $this->crm->id, 'position' => 4]);

        $this->patchJson('/api/v1/tickets/CRM-1', ['statut' => 'en_cours'])->assertJsonPath('data.position', 5);
    });
});

it('refuse la modification au lecteur et aux services', function () {
    connecte('lecteur');
    $this->patchJson('/api/v1/tickets/CRM-1', ['titre' => 'X'])->assertForbidden();
});

it('refuse la modification à un service, même avec toutes les abilities', function () {
    commeService(toutesLesAbilities());
    $this->patchJson('/api/v1/tickets/CRM-1', ['titre' => 'X'])->assertForbidden();
});

it('renvoie 404 pour une référence inconnue', function () {
    connecte('membre');
    $this->patchJson('/api/v1/tickets/CRM-999', ['titre' => 'X'])
        ->assertNotFound()->assertJsonPath('message', 'Ressource introuvable.');
});

it('garde l\'historique en lecture seule', function () {
    connecte('membre');
    $this->patchJson('/api/v1/tickets/CRM-1', ['titre' => 'Nouveau'])->assertOk();
    $ligne = Historique::sole();

    expect(fn () => $ligne->update(['nouvelle_valeur' => 'falsifié']))->toThrow(LogicException::class)
        ->and(fn () => $ligne->delete())->toThrow(LogicException::class);
});
