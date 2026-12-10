<?php

use App\Enums\StatutPublic;
use App\Enums\StatutTicket;

it('respecte la correspondance statut interne → statut public et étape (§ 6.2)', function (StatutTicket $interne, StatutPublic $public, int $etape) {
    expect($interne->statutPublic())->toBe($public)
        ->and($interne->statutPublic()->etape())->toBe($etape);
})->with([
    [StatutTicket::ATrier, StatutPublic::Recue, 0],
    [StatutTicket::AFaire, StatutPublic::PriseEnCompte, 1],
    [StatutTicket::EnCours, StatutPublic::EnCours, 2],
    [StatutTicket::EnTest, StatutPublic::EnCours, 2],
    [StatutTicket::Fait, StatutPublic::Livree, 3],
    [StatutTicket::Refuse, StatutPublic::NonRetenue, 1],
]);

it('range fait et refuse dans le groupe Fermé, les autres dans Ouvert (§ 6.1)', function () {
    expect(StatutTicket::ouverts())->toBe(['a_trier', 'a_faire', 'en_cours', 'en_test'])
        ->and(StatutTicket::Fait->estFerme())->toBeTrue()
        ->and(StatutTicket::Refuse->estFerme())->toBeTrue();
});

it('donne les statuts dans l\'ordre du Kanban, avec leurs couleurs', function () {
    expect(array_map(fn ($s) => $s->value, StatutTicket::cases()))
        ->toBe(['a_trier', 'a_faire', 'en_cours', 'en_test', 'fait', 'refuse'])
        ->and(StatutTicket::EnTest->couleur())->toBe('#7C3AED');
});
