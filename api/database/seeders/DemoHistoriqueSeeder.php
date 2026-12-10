<?php

namespace Database\Seeders;

use App\Actions\CreerTicket;
use App\Enums\StatutTicket;
use App\Models\Application;
use App\Models\Categorie;
use App\Models\Ticket;
use App\Models\Utilisateur;
use App\Support\Acteur;
use Illuminate\Database\Seeder;

/**
 * Tickets de démonstration répartis sur les 6 derniers mois, pour que le tableau
 * de bord (§ 10) ait quelque chose à montrer (environnement local uniquement).
 * Les dates de création et de fin sont antidatées après coup ; l'historique des
 * tickets, lui, garde la date du jour.
 */
class DemoHistoriqueSeeder extends Seeder
{
    private const SUJETS = [
        'Exporter la liste des devis en PDF', 'Doublons dans la recherche des contacts',
        'Ajouter le téléphone mobile sur la fiche contact', 'Relance automatique des devis non signés',
        'Traduire le guide de La Baule en anglais', 'La carte ne s\'affiche pas sur iPhone',
        'Limiter le nombre d\'appels par clé d\'API', 'Historique des échanges sur la fiche client',
        'Documenter les endpoints des guides', 'Synchroniser les avis clients vers le CRM',
        'Lenteur à l\'ouverture des fiches entreprise', 'Filtrer les itinéraires par durée',
        'Afficher les horaires de marée', 'Envoyer un récapitulatif hebdomadaire des relances',
        'Corriger l\'encodage des accents dans l\'export', 'Importer les contacts depuis un CSV',
    ];

    public function run(CreerTicket $creer): void
    {
        if (Ticket::where('created_at', '<', now()->subMonth())->exists()) {
            return; // déjà fait
        }

        mt_srand(42); // mêmes données à chaque installation
        $equipe = Utilisateur::whereIn('email', ['tom@tickets.local', 'tuteur@tickets.local'])->get();
        $acteur = Acteur::depuis($equipe->first());
        $applications = Application::where('active', true)->get();
        $types = ['bug', 'amelioration', 'nouveaute'];
        $priorites = ['basse', 'normale', 'normale', 'haute'];

        for ($moisPasses = 5; $moisPasses >= 0; $moisPasses--) {
            $nombre = mt_rand(5, 9);
            for ($i = 0; $i < $nombre; $i++) {
                $application = $applications[mt_rand(0, $applications->count() - 1)];
                $creation = now()->subMonthsNoOverflow($moisPasses)->startOfMonth()->addDays(mt_rand(0, 27))->setTime(mt_rand(8, 18), mt_rand(0, 59));
                if ($creation->isFuture()) {
                    $creation = now()->subHours(mt_rand(1, 48));
                }

                $ticket = $creer->executer([
                    'application' => $application,
                    'titre' => self::SUJETS[mt_rand(0, count(self::SUJETS) - 1)],
                    'description' => 'Ticket de démonstration antidaté pour les statistiques.',
                    'type' => $types[mt_rand(0, 2)],
                    'priorite' => $priorites[mt_rand(0, 3)],
                    'statut' => 'a_faire',
                    'estimation_heures' => mt_rand(0, 4) === 0 ? null : mt_rand(1, 16) / 2,
                    'assigne_id' => $equipe[mt_rand(0, 1)]->id,
                    'categorie_id' => Categorie::where('application_id', $application->id)->inRandomOrder()->value('id'),
                ], $acteur);

                // Les plus anciens sont plus souvent terminés.
                $fin = $creation->clone()->addDays(mt_rand(1, 20))->addHours(mt_rand(0, 23));
                $termine = $fin->isPast() && mt_rand(0, 9) < 4 + $moisPasses;
                $statut = $termine
                    ? (mt_rand(0, 9) === 0 ? StatutTicket::Refuse : StatutTicket::Fait)
                    : [StatutTicket::ATrier, StatutTicket::AFaire, StatutTicket::EnCours, StatutTicket::EnTest][mt_rand(0, 3)];

                Ticket::whereKey($ticket->id)->update([
                    'statut' => $statut,
                    'created_at' => $creation,
                    'updated_at' => $termine ? $fin : $creation,
                    'termine_le' => $termine ? $fin : null,
                ]);
            }
        }
    }
}
