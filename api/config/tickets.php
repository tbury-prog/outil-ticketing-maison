<?php

return [

    /*
    | Nombre de requêtes autorisées par minute, par clé d'API (services) ou
    | par utilisateur (interface équipe) — § 8.2.
    */
    'limite_debit' => (int) env('API_RATE_LIMIT', 60),

    /* Pagination de l'API (§ 8.1). */
    'pagination' => [
        'par_defaut' => 50,
        'maximum' => 100,
    ],

    /*
    | Mot de passe des comptes créés par le seeder. Vide : un mot de passe
    | aléatoire est généré et affiché une seule fois.
    */
    'seed_mot_de_passe' => env('SEED_MOT_DE_PASSE'),

];
