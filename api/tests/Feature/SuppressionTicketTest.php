<?php

use App\Models\Historique;
use App\Models\Ticket;

// DELETE /tickets/{ref} — § 6.7

beforeEach(function () {
    Ticket::factory()->create(['application_id' => application('CRM')->id]);
});

it('supprime logiquement un ticket (admin) et l\'historise', function () {
    connecte('admin');

    $this->deleteJson('/api/v1/tickets/CRM-1')->assertNoContent();

    $ticket = Ticket::withTrashed()->where('reference', 'CRM-1')->first();
    expect($ticket->trashed())->toBeTrue();
    expect(Historique::sole())->action->toBe('suppression');
    $this->getJson('/api/v1/tickets/CRM-1')->assertNotFound();
    $this->getJson('/api/v1/tickets')->assertJsonPath('meta.total', 0);
});

it('refuse la suppression aux membres et aux lecteurs', function (string $role) {
    connecte($role);

    $this->deleteJson('/api/v1/tickets/CRM-1')->assertForbidden();
    expect(Ticket::count())->toBe(1);
})->with(['membre', 'lecteur']);
