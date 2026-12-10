<?php

use App\Enums\Ability;
use App\Models\Application;
use App\Models\Categorie;
use App\Models\Ticket;

// Applications et catégories — § 6.4, § 7 et § 8.3

beforeEach(function () {
    $this->crm = application('CRM');
});

describe('applications', function () {
    it('liste les applications pour l\'équipe et pour les services', function () {
        connecte('lecteur');
        $this->getJson('/api/v1/applications')->assertOk()->assertJsonPath('data.0', [
            'code' => 'CRM', 'nom' => 'Application CRM', 'prefixe' => 'CRM', 'active' => true,
        ]);
    });

    it('liste les applications pour un service, quelles que soient ses abilities', function () {
        commeService([Ability::TicketsCreate]);
        $this->getJson('/api/v1/applications')->assertOk()->assertJsonCount(1, 'data');
    });

    it('permet à un admin de créer une application', function () {
        connecte('admin');

        $this->postJson('/api/v1/applications', ['code' => 'GUIDES', 'nom' => 'Guides touristiques', 'prefixe' => 'GUI'])
            ->assertCreated()
            ->assertJsonPath('data.prefixe', 'GUI')
            ->assertJsonPath('data.active', true);
    });

    it('valide le code et le préfixe (format et unicité)', function () {
        connecte('admin');

        $this->postJson('/api/v1/applications', ['code' => 'CRM', 'nom' => 'X', 'prefixe' => 'CRM'])
            ->assertJsonValidationErrors(['code', 'prefixe']);
        $this->postJson('/api/v1/applications', ['code' => 'guides touristiques', 'nom' => 'X', 'prefixe' => 'g-1'])
            ->assertJsonValidationErrors(['code', 'prefixe']);
    });

    it('permet de modifier le nom mais pas le code ni le préfixe', function () {
        connecte('admin');

        $this->patchJson('/api/v1/applications/CRM', ['nom' => 'Le CRM'])->assertOk()->assertJsonPath('data.nom', 'Le CRM');
        $this->patchJson('/api/v1/applications/CRM', ['prefixe' => 'CRX', 'code' => 'CRX'])
            ->assertJsonValidationErrors(['prefixe', 'code']);
    });

    it('se désactive et se réactive (PATCH)', function () {
        connecte('admin');

        $this->patchJson('/api/v1/applications/CRM', ['active' => false])->assertOk()->assertJsonPath('data.active', false);
        $this->patchJson('/api/v1/applications/CRM', ['active' => true])->assertOk()->assertJsonPath('data.active', true);
    });

    it('supprime une application qui n\'a jamais servi, avec ses catégories', function () {
        $categorie = Categorie::factory()->create(['application_id' => $this->crm->id]);
        Categorie::factory()->sousCategorieDe($categorie)->create();
        connecte('admin');

        $this->deleteJson('/api/v1/applications/CRM')->assertNoContent();

        expect(Application::where('code', 'CRM')->exists())->toBeFalse()
            ->and(Categorie::count())->toBe(0);
    });

    it('refuse de supprimer une application utilisée par un ticket, même supprimé', function () {
        Ticket::factory()->create(['application_id' => $this->crm->id])->delete();
        connecte('admin');

        $this->deleteJson('/api/v1/applications/CRM')
            ->assertUnprocessable()
            ->assertJsonPath('errors.application.0', "L'application est utilisée par 1 ticket : désactivez-la plutôt.");
        expect(Application::where('code', 'CRM')->exists())->toBeTrue();
    });

    it('refuse de supprimer l\'application par défaut d\'un service', function () {
        commeService([Ability::TicketsCreate], 'crm', $this->crm);
        connecte('admin');

        $this->deleteJson('/api/v1/applications/CRM')
            ->assertUnprocessable()
            ->assertJsonPath('errors.application.0', fn (string $m) => str_contains($m, "changez-la d'abord"));
    });

    it('réserve la gestion aux admins', function () {
        connecte('membre');

        $this->postJson('/api/v1/applications', ['code' => 'X', 'nom' => 'X', 'prefixe' => 'X'])->assertForbidden();
        $this->patchJson('/api/v1/applications/CRM', ['nom' => 'X'])->assertForbidden();
        $this->deleteJson('/api/v1/applications/CRM')->assertForbidden();
    });
});

describe('catégories', function () {
    it('liste les catégories d\'une application en arbre, triées par ordre', function () {
        $b = Categorie::factory()->create(['application_id' => $this->crm->id, 'nom' => 'Entreprises', 'ordre' => 2]);
        $a = Categorie::factory()->create(['application_id' => $this->crm->id, 'nom' => 'Contacts', 'ordre' => 1]);
        Categorie::factory()->sousCategorieDe($a)->create(['nom' => 'Recherche']);
        Categorie::factory()->create(['application_id' => application('GUIDES', 'GUI')->id]);
        connecte('membre');

        $this->getJson('/api/v1/categories?application=CRM')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nom', 'Contacts')
            ->assertJsonPath('data.0.sous_categories.0.nom', 'Recherche')
            ->assertJsonPath('data.1.nom', 'Entreprises')
            ->assertJsonPath('data.1.sous_categories', []);
    });

    it('exige l\'application', function () {
        connecte('membre');
        $this->getJson('/api/v1/categories')->assertJsonValidationErrors('application');
    });

    it('permet à un admin de créer une catégorie et une sous-catégorie', function () {
        connecte('admin');

        $id = $this->postJson('/api/v1/categories', ['application' => 'CRM', 'nom' => 'Contacts'])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/categories', ['application' => 'CRM', 'nom' => 'Recherche', 'parent_id' => $id])
            ->assertCreated()->assertJsonPath('data.parent_id', $id);
    });

    it('limite la profondeur à deux niveaux', function () {
        $parent = Categorie::factory()->create(['application_id' => $this->crm->id]);
        $sous = Categorie::factory()->sousCategorieDe($parent)->create();
        connecte('admin');

        $this->postJson('/api/v1/categories', ['application' => 'CRM', 'nom' => 'Trop profond', 'parent_id' => $sous->id])
            ->assertJsonValidationErrors('parent_id');
        // Une catégorie qui a des enfants ne peut pas devenir une sous-catégorie.
        $autre = Categorie::factory()->create(['application_id' => $this->crm->id]);
        $this->patchJson("/api/v1/categories/{$parent->id}", ['parent_id' => $autre->id])
            ->assertJsonValidationErrors('parent_id');
    });

    it('garde la contrainte au niveau du modèle', function () {
        $parent = Categorie::factory()->create(['application_id' => $this->crm->id]);
        $sous = Categorie::factory()->sousCategorieDe($parent)->create();

        expect(fn () => Categorie::factory()->sousCategorieDe($sous)->create())->toThrow(LogicException::class);
    });

    it('refuse un parent d\'une autre application', function () {
        $autre = Categorie::factory()->create(['application_id' => application('GUIDES', 'GUI')->id]);
        connecte('admin');

        $this->postJson('/api/v1/categories', ['application' => 'CRM', 'nom' => 'X', 'parent_id' => $autre->id])
            ->assertJsonValidationErrors('parent_id');
    });

    it('modifie le nom, l\'ordre et l\'état actif', function () {
        $categorie = Categorie::factory()->create(['application_id' => $this->crm->id]);
        connecte('admin');

        $this->patchJson("/api/v1/categories/{$categorie->id}", ['nom' => 'Renommée', 'ordre' => 3, 'active' => false])
            ->assertOk()
            ->assertJsonPath('data.nom', 'Renommée')
            ->assertJsonPath('data.ordre', 3)
            ->assertJsonPath('data.active', false);
    });

    it('supprime une catégorie qui n\'a jamais servi, avec ses sous-catégories', function () {
        $categorie = Categorie::factory()->create(['application_id' => $this->crm->id]);
        Categorie::factory()->sousCategorieDe($categorie)->create();
        $autre = Categorie::factory()->create(['application_id' => $this->crm->id]);
        connecte('admin');

        $this->deleteJson("/api/v1/categories/{$categorie->id}")->assertNoContent();

        expect(Categorie::pluck('id')->all())->toBe([$autre->id]);
    });

    it('refuse de supprimer une catégorie dont une sous-catégorie sert à un ticket', function () {
        $categorie = Categorie::factory()->create(['application_id' => $this->crm->id]);
        $sous = Categorie::factory()->sousCategorieDe($categorie)->create();
        Ticket::factory()->create(['application_id' => $this->crm->id, 'categorie_id' => $sous->id]);
        connecte('admin');

        $this->deleteJson("/api/v1/categories/{$categorie->id}")
            ->assertUnprocessable()
            ->assertJsonPath('errors.categorie.0', 'La catégorie (ou ses sous-catégories) est utilisée par 1 ticket : désactivez-la plutôt.');
        expect(Categorie::count())->toBe(2);
    });

    it('supprime une sous-catégorie inutilisée sans toucher à sa catégorie', function () {
        $categorie = Categorie::factory()->create(['application_id' => $this->crm->id]);
        $sous = Categorie::factory()->sousCategorieDe($categorie)->create();
        connecte('admin');

        $this->deleteJson("/api/v1/categories/{$sous->id}")->assertNoContent();
        expect(Categorie::pluck('id')->all())->toBe([$categorie->id]);
    });

    it('refuse une catégorie désactivée sur un ticket', function () {
        $categorie = Categorie::factory()->create(['application_id' => $this->crm->id, 'active' => false]);
        connecte('membre');

        $this->postJson('/api/v1/tickets', ['application' => 'CRM', 'titre' => 'T', 'type' => 'bug', 'categorie_id' => $categorie->id])
            ->assertJsonValidationErrors('categorie_id');
    });

    it('réserve la gestion aux admins', function () {
        connecte('membre');

        $this->postJson('/api/v1/categories', ['application' => 'CRM', 'nom' => 'X'])->assertForbidden();
        $categorie = Categorie::factory()->create(['application_id' => $this->crm->id]);
        $this->deleteJson("/api/v1/categories/{$categorie->id}")->assertForbidden();
    });
});
