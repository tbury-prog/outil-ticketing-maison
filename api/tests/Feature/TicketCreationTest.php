<?php

use App\Enums\Ability;
use App\Models\Categorie;
use App\Models\Historique;
use App\Models\Ticket;
use App\Models\Utilisateur;
use Laravel\Sanctum\PersonalAccessToken;

// POST /tickets — § 6.1, § 6.4, § 8.4

beforeEach(function () {
    $this->crm = application('CRM');
});

describe('par l\'équipe', function () {
    it('crée un ticket en « a_faire » par défaut, avec tous ses champs', function () {
        $assigne = Utilisateur::factory()->create(['nom' => 'Tuteur', 'initiales' => 'TU']);
        $categorie = Categorie::factory()->create(['application_id' => $this->crm->id, 'nom' => 'Contacts']);
        $sous = Categorie::factory()->sousCategorieDe($categorie)->create(['nom' => 'Recherche']);
        connecte('membre');

        $this->postJson('/api/v1/tickets', [
            'application' => 'CRM',
            'titre' => 'Filtrer les contacts par ville',
            'description' => "Ligne 1\nLigne 2",
            'type' => 'amelioration',
            'priorite' => 'haute',
            'estimation_heures' => 1.5,
            'categorie_id' => $sous->id,
            'assigne_id' => $assigne->id,
            'demandeur' => ['nom' => 'Marie Dupont', 'email' => 'marie@exemple.fr'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.reference', 'CRM-1')
            ->assertJsonPath('data.statut', 'a_faire')
            ->assertJsonPath('data.statut_public', 'prise_en_compte')
            ->assertJsonPath('data.description', "Ligne 1\nLigne 2")
            ->assertJsonPath('data.priorite', 'haute')
            ->assertJsonPath('data.estimation_heures', 1.5)
            ->assertJsonPath('data.categorie.nom', 'Recherche')
            ->assertJsonPath('data.categorie.parent.nom', 'Contacts')
            ->assertJsonPath('data.assigne.initiales', 'TU')
            ->assertJsonPath('data.createur_type', 'utilisateur')
            ->assertJsonPath('data.source', null)
            ->assertJsonPath('data.demandeur.nom', 'Marie Dupont');
    });

    it('accepte un statut choisi à la création', function () {
        connecte('membre');

        $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'T', 'type' => 'bug', 'statut' => 'en_cours'])
            ->assertCreated()->assertJsonPath('data.statut', 'en_cours');
    });

    it('fixe termine_le pour un ticket créé directement en « fait »', function () {
        connecte('membre');

        $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'T', 'type' => 'bug', 'statut' => 'fait'])
            ->assertCreated();

        expect(Ticket::first()->termine_le)->not->toBeNull();
    });

    it('exige un commentaire public pour créer un ticket en « refuse »', function () {
        connecte('membre');

        $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'T', 'type' => 'bug', 'statut' => 'refuse'])
            ->assertStatus(422)->assertJsonValidationErrors('commentaire_refus');

        $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'T', 'type' => 'bug', 'statut' => 'refuse', 'commentaire_refus' => 'Hors périmètre.'])
            ->assertCreated();
        expect(Ticket::first()->commentaires()->first())
            ->texte->toBe('Hors périmètre.')
            ->visibilite->value->toBe('publique');
    });

    it('historise la création', function () {
        $moi = connecte('membre', ['nom' => 'Tom Bury']);

        $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'T', 'type' => 'bug'])->assertCreated();

        $ligne = Historique::sole();
        expect($ligne)
            ->action->toBe('creation')
            ->auteur_type->value->toBe('utilisateur')
            ->auteur_id->toBe($moi->id)
            ->auteur_nom->toBe('Tom Bury');
    });

    it('place le nouveau ticket en bas de sa colonne du Kanban', function () {
        Ticket::factory()->create(['application_id' => $this->crm->id, 'position' => 7]);
        connecte('membre');

        $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'T', 'type' => 'bug'])
            ->assertJsonPath('data.position', 8);
    });

    it('refuse le lecteur', function () {
        connecte('lecteur');

        $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'T', 'type' => 'bug'])
            ->assertForbidden();
    });
});

describe('validation', function () {
    beforeEach(fn () => connecte('membre'));

    it('renvoie le format d\'erreur du § 8.1', function () {
        $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'type' => 'bug'])
            ->assertStatus(422)
            ->assertExactJson([
                'message' => 'Données invalides',
                'errors' => ['titre' => ['Le titre est obligatoire.']],
            ]);
    });

    it('limite le titre à 200 caractères', function () {
        $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => str_repeat('a', 201), 'type' => 'bug'])
            ->assertJsonValidationErrors('titre');
    });

    it('refuse les valeurs inconnues de type, priorité et statut', function () {
        $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'T', 'type' => 'feature', 'priorite' => 'urgente', 'statut' => 'ferme'])
            ->assertJsonValidationErrors(['type', 'priorite', 'statut']);
    });

    it('accepte une estimation par pas de 0,5 h uniquement', function (mixed $estimation, bool $valide) {
        $reponse = $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'T', 'type' => 'bug', 'estimation_heures' => $estimation]);

        $valide ? $reponse->assertCreated() : $reponse->assertJsonValidationErrors('estimation_heures');
    })->with([
        [0.5, true], [2, true], [12.5, true], [null, true],
        [0.3, false], [1.25, false], [-1, false], ['abc', false],
    ]);

    it('refuse une application inconnue ou inactive', function () {
        application('VIEILLE', 'VIE', active: false);

        $this->postJson('/api/v1/tickets', ['application' => 'INCONNUE', 'titre' => 'T', 'type' => 'bug'])
            ->assertJsonValidationErrors('application');
        $this->postJson('/api/v1/tickets', ['application' => 'VIEILLE', 'titre' => 'T', 'type' => 'bug'])
            ->assertJsonValidationErrors('application');
    });

    it('refuse une catégorie d\'une autre application', function () {
        $autre = Categorie::factory()->create(['application_id' => application('GUIDES', 'GUI')->id]);

        $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'T', 'type' => 'bug', 'categorie_id' => $autre->id])
            ->assertJsonValidationErrors('categorie_id');
    });

    it('refuse un assigné désactivé', function () {
        $ancien = Utilisateur::factory()->inactif()->create();

        $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'T', 'type' => 'bug', 'assigne_id' => $ancien->id])
            ->assertJsonValidationErrors('assigne_id');
    });
});

describe('par un service', function () {
    $demande = fn (array $surcharge = []) => $surcharge + [
        'application' => 'CRM',
        'type' => 'amelioration',
        'titre' => 'Pouvoir filtrer les contacts par ville',
        'description' => 'Aujourd\'hui je dois parcourir toute la liste…',
        'priorite' => 'normale',
        'demandeur' => ['id' => '1234', 'nom' => 'Marie Dupont', 'email' => 'marie@exemple.fr'],
    ];

    it('crée le ticket en « a_trier » avec la source du service, et répond comme au § 8.4', function () use ($demande) {
        commeService([Ability::TicketsCreate], 'crm');

        $this->postJson('/api/v1/tickets', $demande(['statut' => 'fait', 'assigne_id' => 1, 'estimation_heures' => 3]))
            ->assertCreated()
            ->assertJsonPath('data.reference', 'CRM-1')
            ->assertJsonPath('data.statut', 'a_trier')
            ->assertJsonPath('data.statut_public', 'recue')
            ->assertJsonStructure(['data' => ['reference', 'statut', 'statut_public', 'created_at']])
            ->assertJsonMissingPath('data.titre');

        $ticket = Ticket::sole();
        expect($ticket)
            ->source->toBe('crm')
            ->demandeur_externe_id->toBe('1234')
            ->demandeur_nom->toBe('Marie Dupont')
            ->createur_type->value->toBe('service')
            ->assigne_id->toBeNull()
            ->estimation_heures->toBeNull()
            ->termine_le->toBeNull();
        expect($ticket->createur_id)->toBe(PersonalAccessToken::sole()->id);
    });

    it('historise la création au nom du service', function () use ($demande) {
        commeService([Ability::TicketsCreate], 'crm');

        $this->postJson('/api/v1/tickets', $demande())->assertCreated();

        expect(Historique::sole())->auteur_type->value->toBe('service')->auteur_nom->toBe('Service CRM');
    });

    it('utilise l\'application par défaut du service quand l\'application n\'est pas donnée (« Je ne sais pas »)', function () use ($demande) {
        commeService([Ability::TicketsCreate], 'crm', $this->crm);

        $corps = $demande();
        unset($corps['application']);
        $this->postJson('/api/v1/tickets', $corps)->assertCreated()->assertJsonPath('data.reference', 'CRM-1');
    });

    it('exige l\'application si le service n\'a pas d\'application par défaut', function () use ($demande) {
        commeService([Ability::TicketsCreate], 'crm');

        $this->postJson('/api/v1/tickets', $demande(['application' => null]))->assertJsonValidationErrors('application');
    });

    it('exige le demandeur', function () use ($demande) {
        commeService([Ability::TicketsCreate], 'crm');

        $this->postJson('/api/v1/tickets', $demande(['demandeur' => null]))
            ->assertJsonValidationErrors(['demandeur', 'demandeur.id', 'demandeur.nom']);
    });

    it('refuse un service sans l\'ability tickets:create', function () use ($demande) {
        commeService([Ability::TicketsRead, Ability::TicketsReadOwn, Ability::CommentsCreate], 'crm');

        $this->postJson('/api/v1/tickets', $demande())->assertForbidden();
    });
});
