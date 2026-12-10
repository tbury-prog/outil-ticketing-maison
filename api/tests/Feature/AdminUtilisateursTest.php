<?php

use App\Enums\Role;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// /admin/utilisateurs et /auth/mot-de-passe — § 12.7 et § 18.5

it('réserve l\'administration aux admins', function (string $role) {
    connecte($role);

    foreach (['utilisateurs', 'services', 'webhooks'] as $ressource) {
        $this->getJson("/api/v1/admin/{$ressource}")->assertForbidden();
    }
})->with(['membre', 'lecteur']);

it('ferme l\'administration aux visiteurs et aux services', function () {
    $this->getJson('/api/v1/admin/utilisateurs')->assertUnauthorized();

    commeService(toutesLesAbilities());
    $this->getJson('/api/v1/admin/utilisateurs')->assertForbidden();
});

it('liste tous les comptes, désactivés compris', function () {
    connecte('admin');
    Utilisateur::factory()->create(['actif' => false]);

    $this->getJson('/api/v1/admin/utilisateurs')->assertOk()->assertJsonCount(2, 'data');
});

it('crée un compte avec un mot de passe généré, affiché une seule fois', function () {
    connecte('admin');

    $reponse = $this->postJson('/api/v1/admin/utilisateurs', [
        'nom' => 'Jeanne Martin', 'email' => 'Jeanne@Tickets.local', 'role' => 'membre',
    ])->assertCreated()
        ->assertJsonPath('data.email', 'jeanne@tickets.local')
        ->assertJsonPath('data.initiales', 'JM')
        ->assertJsonPath('data.actif', true);

    $motDePasse = $reponse->json('mot_de_passe');
    expect($motDePasse)->toHaveLength(16);
    expect(Hash::check($motDePasse, Utilisateur::where('email', 'jeanne@tickets.local')->value('password')))->toBeTrue();
    $this->getJson('/api/v1/admin/utilisateurs')->assertDontSee($motDePasse);
});

it('valide un nouveau compte', function () {
    $admin = connecte('admin');

    $this->postJson('/api/v1/admin/utilisateurs', ['nom' => '', 'email' => $admin->email, 'role' => 'chef'])
        ->assertJsonValidationErrors(['nom', 'email', 'role']);
});

it('modifie le rôle et désactive un compte, en fermant ses sessions', function () {
    config(['session.driver' => 'database']);
    connecte('admin');
    $membre = Utilisateur::factory()->create(['role' => Role::Membre]);
    DB::table('sessions')->insert(['id' => 'session-membre', 'user_id' => $membre->id, 'payload' => '', 'last_activity' => time()]);

    $this->patchJson("/api/v1/admin/utilisateurs/{$membre->id}", ['role' => 'lecteur'])
        ->assertOk()->assertJsonPath('data.role', 'lecteur');
    $this->deleteJson("/api/v1/admin/utilisateurs/{$membre->id}")
        ->assertOk()->assertJsonPath('data.actif', false);

    expect(DB::table('sessions')->where('user_id', $membre->id)->exists())->toBeFalse();
});

it('empêche un admin de se désactiver ou de perdre son rôle', function () {
    $admin = connecte('admin');
    Utilisateur::factory()->create(['role' => Role::Admin]);

    $this->deleteJson("/api/v1/admin/utilisateurs/{$admin->id}")->assertJsonValidationErrors('actif');
    $this->patchJson("/api/v1/admin/utilisateurs/{$admin->id}", ['role' => 'membre'])->assertJsonValidationErrors('role');
});

it('garde toujours un admin actif', function () {
    connecte('admin');
    $autre = Utilisateur::factory()->create(['role' => Role::Admin]);

    // Deux admins : on peut en rétrograder un.
    $this->patchJson("/api/v1/admin/utilisateurs/{$autre->id}", ['role' => 'membre'])->assertOk();
});

it('réinitialise un mot de passe et ferme les sessions de la personne', function () {
    config(['session.driver' => 'database']);
    connecte('admin');
    $membre = Utilisateur::factory()->create();
    DB::table('sessions')->insert(['id' => 'session-membre', 'user_id' => $membre->id, 'payload' => '', 'last_activity' => time()]);

    $motDePasse = $this->postJson("/api/v1/admin/utilisateurs/{$membre->id}/mot-de-passe")
        ->assertOk()->json('mot_de_passe');

    expect(Hash::check($motDePasse, $membre->fresh()->password))->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $membre->id)->exists())->toBeFalse();
});

it('laisse chacun changer son mot de passe', function () {
    $moi = connecte('lecteur', ['password' => 'ancien-mot-de-passe']);

    $this->putJson('/api/v1/auth/mot-de-passe', [
        'mot_de_passe_actuel' => 'ancien-mot-de-passe',
        'mot_de_passe' => 'nouveau-mot-de-passe',
        'mot_de_passe_confirmation' => 'nouveau-mot-de-passe',
    ])->assertNoContent();

    expect(Hash::check('nouveau-mot-de-passe', $moi->fresh()->password))->toBeTrue();
});

it('vérifie le mot de passe actuel, la confirmation et la longueur (12)', function () {
    connecte('membre', ['password' => 'ancien-mot-de-passe']);

    $this->putJson('/api/v1/auth/mot-de-passe', [
        'mot_de_passe_actuel' => 'faux',
        'mot_de_passe' => 'court',
        'mot_de_passe_confirmation' => 'autre',
    ])->assertJsonValidationErrors(['mot_de_passe_actuel', 'mot_de_passe']);
});
