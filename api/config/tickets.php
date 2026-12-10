<?php

return [

    /* Requêtes autorisées par minute et par clé d'API (services) — § 8.2. */
    'limite_debit' => (int) env('API_RATE_LIMIT', 60),

    /* Requêtes autorisées par minute et par utilisateur de l'interface équipe. */
    'limite_debit_equipe' => (int) env('API_RATE_LIMIT_EQUIPE', 600),

    /*
    | Fuseau des dates affichées à l'équipe (export Excel, mois des statistiques).
    | Les dates restent enregistrées en UTC.
    */
    'fuseau' => env('TICKETS_FUSEAU', 'Europe/Paris'),

    /*
    | Webhooks : URL en http:// acceptées (développement). En production, seul
    | https:// est accepté. Par défaut : vrai en environnement local uniquement.
    */
    'webhooks_http_autorise' => in_array(env('WEBHOOKS_HTTP_AUTORISE'), [null, ''], true)
        ? env('APP_ENV') === 'local'
        : (bool) env('WEBHOOKS_HTTP_AUTORISE'),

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
