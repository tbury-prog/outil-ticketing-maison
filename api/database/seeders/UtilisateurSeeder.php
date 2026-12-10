<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Comptes initiaux : 2 admins et 1 lecteur (§ 15, lot 1).
 *
 * Le mot de passe vient de SEED_MOT_DE_PASSE (.env, via config/tickets.php). S'il est vide, un mot de
 * passe aléatoire est généré et affiché une seule fois.
 */
class UtilisateurSeeder extends Seeder
{
    public function run(): void
    {
        $motDePasse = config('tickets.seed_mot_de_passe') ?: Str::password(16, symbols: false);

        $comptes = [
            ['nom' => 'Tom Bury', 'initiales' => 'TB', 'email' => 'tom@tickets.local', 'role' => Role::Admin],
            ['nom' => 'Benjamin Planton', 'initiales' => 'BP', 'email' => 'tuteur@tickets.local', 'role' => Role::Admin],
            ['nom' => 'Frédéric Larzinière', 'initiales' => 'FL', 'email' => 'patron@tickets.local', 'role' => Role::Lecteur],
        ];

        $crees = 0;
        foreach ($comptes as $compte) {
            $utilisateur = Utilisateur::firstOrCreate(['email' => $compte['email']], $compte + ['password' => $motDePasse]);
            $crees += $utilisateur->wasRecentlyCreated ? 1 : 0;
        }

        if ($crees > 0 && ! config('tickets.seed_mot_de_passe')) {
            $this->command?->warn("Mot de passe des comptes créés : {$motDePasse} (à changer, il ne sera plus affiché)");
        }
    }
}
