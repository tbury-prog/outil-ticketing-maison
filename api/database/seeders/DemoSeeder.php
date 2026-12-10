<?php

namespace Database\Seeders;

use App\Actions\AjouterCommentaire;
use App\Actions\CreerTicket;
use App\Actions\ModifierTicket;
use App\Enums\Visibilite;
use App\Models\Application;
use App\Models\Categorie;
use App\Models\Ticket;
use App\Models\Utilisateur;
use App\Support\Acteur;
use Illuminate\Database\Seeder;

/** Quelques tickets de démonstration (environnement local uniquement). */
class DemoSeeder extends Seeder
{
    public function run(CreerTicket $creer, ModifierTicket $modifier, AjouterCommentaire $commenter): void
    {
        if (Ticket::exists()) {
            return;
        }

        $tom = Utilisateur::where('email', 'tom@tickets.local')->firstOrFail();
        $tuteur = Utilisateur::where('email', 'tuteur@tickets.local')->firstOrFail();
        $acteur = Acteur::depuis($tom);
        $crm = Application::where('code', 'CRM')->firstOrFail();
        $guides = Application::where('code', 'GUIDES')->firstOrFail();
        $categorie = fn (string $nom) => Categorie::where('nom', $nom)->value('id');

        $tickets = [
            [$crm, 'Pouvoir filtrer les contacts par ville', 'amelioration', 'normale', 'a_trier', null, null, 'Recherche'],
            [$crm, 'SIRET obligatoire à la création d\'une entreprise', 'amelioration', 'haute', 'a_faire', 2, $tom, 'Fiche entreprise'],
            [$crm, 'Erreur 500 à l\'export des contacts', 'bug', 'haute', 'en_cours', 1.5, $tom, 'Fiche contact'],
            [$crm, 'Tableau de bord : nombre de relances du jour', 'nouveaute', 'basse', 'a_faire', 4, null, 'Tableau de bord'],
            [$guides, 'Ajouter les horaires d\'ouverture aux fiches lieux', 'nouveaute', 'normale', 'en_test', 3, $tuteur, 'Fiches lieux'],
            [$guides, 'Carte des itinéraires qui ne se charge pas sur mobile', 'bug', 'haute', 'fait', 2.5, $tuteur, 'Itinéraires'],
        ];

        foreach ($tickets as [$application, $titre, $type, $priorite, $statut, $estimation, $assigne, $nomCategorie]) {
            $ticket = $creer->executer([
                'application' => $application,
                'titre' => $titre,
                'description' => "Description de démonstration.\nDeuxième ligne.",
                'type' => $type,
                'priorite' => $priorite,
                'statut' => 'a_faire',
                'estimation_heures' => $estimation,
                'assigne_id' => $assigne?->id,
                'categorie_id' => $categorie($nomCategorie),
            ], $acteur);

            if ($statut !== 'a_faire') {
                $modifier->executer($ticket, ['statut' => $statut], $acteur);
            }
        }

        $commenter->executer(Ticket::where('reference', 'CRM-2')->firstOrFail(), 'Prévu pour la prochaine mise à jour.', Visibilite::Publique, $acteur);
    }
}
