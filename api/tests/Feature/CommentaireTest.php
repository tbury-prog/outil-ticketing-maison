<?php

use App\Enums\Ability;
use App\Events\CommentairePublicAjoute;
use App\Models\Commentaire;
use App\Models\Historique;
use App\Models\Ticket;
use Illuminate\Support\Facades\Event;

// Commentaires — § 6.6

beforeEach(function () {
    $this->crm = application('CRM');
    $this->ticket = Ticket::factory()->deSource('crm', '1234', 'Marie Dupont')->create(['application_id' => $this->crm->id]);
});

it('ajoute un commentaire interne par défaut et l\'historise', function () {
    connecte('membre', ['nom' => 'Tom Bury']);

    $this->postJson('/api/v1/tickets/CRM-1/commentaires', ['texte' => 'Je regarde.'])
        ->assertCreated()
        ->assertJsonPath('data.visibilite', 'interne')
        ->assertJsonPath('data.auteur.nom', 'Tom Bury')
        ->assertJsonPath('data.texte', 'Je regarde.');

    expect(Historique::sole())->action->toBe('commentaire')->nouvelle_valeur->toBe('interne');
});

it('ajoute un commentaire public et déclenche l\'événement', function () {
    Event::fake([CommentairePublicAjoute::class]);
    connecte('membre');

    $this->postJson('/api/v1/tickets/CRM-1/commentaires', ['texte' => 'Prévu.', 'visibilite' => 'publique'])
        ->assertCreated()->assertJsonPath('data.visibilite', 'publique');

    Event::assertDispatched(CommentairePublicAjoute::class);
});

it('n\'émet pas l\'événement pour un commentaire interne', function () {
    Event::fake([CommentairePublicAjoute::class]);
    connecte('membre');

    $this->postJson('/api/v1/tickets/CRM-1/commentaires', ['texte' => 'Interne.'])->assertCreated();

    Event::assertNotDispatched(CommentairePublicAjoute::class);
});

it('valide le texte et la visibilité', function () {
    connecte('membre');

    $this->postJson('/api/v1/tickets/CRM-1/commentaires', ['texte' => '', 'visibilite' => 'privee'])
        ->assertJsonValidationErrors(['texte', 'visibilite']);
});

it('liste tous les commentaires du plus ancien au plus récent, pour l\'équipe', function () {
    Commentaire::factory()->create(['ticket_id' => $this->ticket->id, 'texte' => 'Premier']);
    $this->travel(1)->minutes();
    Commentaire::factory()->publique()->create(['ticket_id' => $this->ticket->id, 'texte' => 'Second']);
    connecte('lecteur');

    $this->getJson('/api/v1/tickets/CRM-1/commentaires')
        ->assertOk()
        ->assertJsonPath('data.0.texte', 'Premier')
        ->assertJsonPath('data.1.texte', 'Second');
});

it('refuse au lecteur d\'ajouter un commentaire', function () {
    connecte('lecteur');

    $this->postJson('/api/v1/tickets/CRM-1/commentaires', ['texte' => 'X'])->assertForbidden();
});

describe('par un service', function () {
    it('force la visibilité publique et prend le nom transmis', function () {
        commeService([Ability::CommentsCreate], 'crm');

        $this->postJson('/api/v1/tickets/CRM-1/commentaires', ['texte' => 'Toujours bloqué.', 'visibilite' => 'interne', 'auteur_nom' => 'Marie D.'])
            ->assertCreated()
            ->assertJsonPath('data.visibilite', 'publique')
            ->assertJsonPath('data.auteur.type', 'service')
            ->assertJsonPath('data.auteur.nom', 'Marie D.');

        expect(Historique::sole())->auteur_nom->toBe('Service CRM');
    });

    it('prend le nom du demandeur du ticket à défaut', function () {
        commeService([Ability::CommentsCreate], 'crm');

        $this->postJson('/api/v1/tickets/CRM-1/commentaires', ['texte' => 'Merci.'])
            ->assertJsonPath('data.auteur.nom', 'Marie Dupont');
    });

    it('refuse un ticket d\'une autre source', function () {
        commeService([Ability::CommentsCreate], 'guides');

        $this->postJson('/api/v1/tickets/CRM-1/commentaires', ['texte' => 'X'])->assertForbidden();
    });

    it('refuse un service sans « comments:create »', function () {
        commeService([Ability::TicketsCreate, Ability::TicketsReadOwn, Ability::TicketsRead], 'crm');

        $this->postJson('/api/v1/tickets/CRM-1/commentaires', ['texte' => 'X'])->assertForbidden();
    });

    it('ne donne pas accès à la liste complète des commentaires', function () {
        commeService(toutesLesAbilities(), 'crm');

        $this->getJson('/api/v1/tickets/CRM-1/commentaires')->assertForbidden();
    });
});

describe('suppression', function () {
    beforeEach(function () {
        $this->commentaire = Commentaire::factory()->create(['ticket_id' => $this->ticket->id, 'texte' => 'À supprimer']);
    });

    it('permet à un admin de supprimer un commentaire, et l\'historise', function () {
        connecte('admin', ['nom' => 'Admin']);

        $this->deleteJson("/api/v1/tickets/CRM-1/commentaires/{$this->commentaire->id}")->assertNoContent();

        expect($this->commentaire->refresh()->trashed())->toBeTrue();
        expect(Historique::sole())->action->toBe('suppression_commentaire')->ancienne_valeur->toBe('À supprimer')->auteur_nom->toBe('Admin');
        $this->getJson('/api/v1/tickets/CRM-1/commentaires')->assertJsonCount(0, 'data');
    });

    it('refuse la suppression à un membre', function () {
        connecte('membre');

        $this->deleteJson("/api/v1/tickets/CRM-1/commentaires/{$this->commentaire->id}")->assertForbidden();
    });

    it('renvoie 404 si le commentaire n\'appartient pas au ticket', function () {
        Ticket::factory()->create(['application_id' => $this->crm->id]);
        connecte('admin');

        $this->deleteJson("/api/v1/tickets/CRM-2/commentaires/{$this->commentaire->id}")->assertNotFound();
    });
});
