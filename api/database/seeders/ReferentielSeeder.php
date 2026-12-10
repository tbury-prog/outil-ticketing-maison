<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Categorie;
use Illuminate\Database\Seeder;

/**
 * Applications CRM / GUIDES / API et catégories d'exemple. Les vraies
 * catégories seront reprises de l'Excel du tuteur (§ 17, question 3).
 */
class ReferentielSeeder extends Seeder
{
    public function run(): void
    {
        $applications = [
            ['code' => 'CRM', 'nom' => 'CRM', 'prefixe' => 'CRM', 'categories' => [
                'Contacts' => ['Fiche contact', 'Recherche'],
                'Entreprises' => ['Fiche entreprise', 'Import'],
                'Tableau de bord' => [],
            ]],
            ['code' => 'GUIDES', 'nom' => 'Guides touristiques', 'prefixe' => 'GUI', 'categories' => [
                'Contenus' => ['Fiches lieux', 'Itinéraires'],
                'Interface de gestion' => [],
            ]],
            ['code' => 'API', 'nom' => 'API de liaison', 'prefixe' => 'API', 'categories' => [
                'Synchronisation' => [],
                'Authentification' => [],
            ]],
        ];

        foreach ($applications as $donnees) {
            $application = Application::firstOrCreate(
                ['code' => $donnees['code']],
                ['nom' => $donnees['nom'], 'prefixe' => $donnees['prefixe']],
            );

            $ordre = 0;
            foreach ($donnees['categories'] as $nom => $sousCategories) {
                $categorie = Categorie::firstOrCreate(
                    ['application_id' => $application->id, 'parent_id' => null, 'nom' => $nom],
                    ['ordre' => $ordre++],
                );
                foreach ($sousCategories as $i => $sousNom) {
                    Categorie::firstOrCreate(
                        ['application_id' => $application->id, 'parent_id' => $categorie->id, 'nom' => $sousNom],
                        ['ordre' => $i],
                    );
                }
            }
        }
    }
}
