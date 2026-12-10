<?php

use App\Actions\CreerTicket;
use App\Models\Application;
use App\Models\Ticket;
use App\Services\GenerateurReference;
use App\Support\Acteur;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// § 6.3 — Référence des tickets

beforeEach(function () {
    $this->crm = application('CRM');
    $this->guides = application('GUIDES', 'GUI');
    connecte('admin');
});

function creerVia(string $application, string $titre = 'Un ticket'): string
{
    return test()->postJson('/api/v1/tickets', ['application' => $application, 'titre' => $titre, 'type' => 'bug'])
        ->assertCreated()
        ->json('data.reference');
}

it('numérote séquentiellement par application, au format PREFIXE-NUMERO', function () {
    expect(creerVia('CRM'))->toBe('CRM-1')
        ->and(creerVia('CRM'))->toBe('CRM-2')
        ->and(creerVia('GUIDES'))->toBe('GUI-1')
        ->and(creerVia('CRM'))->toBe('CRM-3');

    expect($this->crm->refresh()->dernier_numero)->toBe(3);
});

it('ne laisse pas de trou quand une création échoue', function () {
    creerVia('CRM');

    // Création refusée en cours de transaction (refus sans commentaire) : le compteur est annulé.
    try {
        app(CreerTicket::class)->executer([
            'application' => $this->crm, 'titre' => 'X', 'type' => 'bug', 'statut' => 'refuse',
        ], Acteur::depuis(auth()->user()));
    } catch (ValidationException) {
    }

    expect($this->crm->refresh()->dernier_numero)->toBe(1)
        ->and(creerVia('CRM'))->toBe('CRM-2');
});

it('verrouille la ligne du compteur (SELECT … FOR UPDATE) pour les créations simultanées', function () {
    $requetes = [];
    DB::listen(function ($requete) use (&$requetes) {
        $requetes[] = strtolower($requete->sql);
    });

    DB::transaction(fn () => app(GenerateurReference::class)->attribuer($this->crm));

    expect(collect($requetes)->contains(fn ($sql) => str_contains($sql, 'from `applications`') && str_ends_with($sql, 'for update')))
        ->toBeTrue();
});

it('garde sa référence quand le ticket change d\'application', function () {
    $reference = creerVia('CRM');

    $this->patchJson("/api/v1/tickets/{$reference}", ['application' => 'GUIDES'])
        ->assertOk()
        ->assertJsonPath('data.reference', 'CRM-1')
        ->assertJsonPath('data.application.code', 'GUIDES');

    // La numérotation de l'application d'arrivée n'est pas affectée.
    expect(creerVia('GUIDES'))->toBe('GUI-1');
});

it('identifie les tickets par leur référence et n\'expose jamais l\'id interne', function () {
    $reference = creerVia('CRM');

    $this->getJson("/api/v1/tickets/{$reference}")->assertOk()->assertJsonMissingPath('data.id');
    $this->getJson('/api/v1/tickets')->assertJsonMissingPath('data.0.id');

    $id = Ticket::where('reference', $reference)->value('id');
    $this->getJson("/api/v1/tickets/{$id}")->assertNotFound();
});

it('garantit l\'unicité de la référence en base', function () {
    creerVia('CRM');
    Application::whereKey($this->crm->id)->update(['dernier_numero' => 0]);

    expect(fn () => Ticket::factory()->create(['application_id' => $this->crm->id, 'reference' => 'CRM-1']))
        ->toThrow(UniqueConstraintViolationException::class);
});
