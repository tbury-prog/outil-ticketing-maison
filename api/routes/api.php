<?php

use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategorieController;
use App\Http\Controllers\Api\CommentaireController;
use App\Http\Controllers\Api\DemandeurController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\HistoriqueController;
use App\Http\Controllers\Api\StatistiquesController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\UtilisateurController;
use Illuminate\Support\Facades\Route;

/*
| API REST v1 (§ 8). Préfixe complet : /api/v1.
| Équipe : session Sanctum (SPA). Services : Authorization: Bearer <jeton>.
*/

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:connexion');

    Route::middleware(['auth:sanctum', 'acteur.actif', 'throttle:api'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::get('utilisateurs', [UtilisateurController::class, 'index']);

        // Tickets
        Route::get('tickets', [TicketController::class, 'index']);
        Route::post('tickets', [TicketController::class, 'store']);
        Route::get('tickets/{ticket}', [TicketController::class, 'show']);
        Route::patch('tickets/{ticket}', [TicketController::class, 'update']);
        Route::patch('tickets/{ticket}/position', [TicketController::class, 'position']);
        Route::delete('tickets/{ticket}', [TicketController::class, 'destroy']);

        // Export Excel (§ 11) et statistiques (§ 10)
        Route::get('export.xlsx', ExportController::class);
        Route::get('stats', StatistiquesController::class);

        // Commentaires et historique
        Route::get('tickets/{ticket}/commentaires', [CommentaireController::class, 'index']);
        Route::post('tickets/{ticket}/commentaires', [CommentaireController::class, 'store']);
        Route::delete('tickets/{ticket}/commentaires/{commentaire}', [CommentaireController::class, 'destroy'])->scopeBindings();
        Route::get('tickets/{ticket}/historique', [HistoriqueController::class, 'index']);

        // Vue publique « Mes demandes » (services, ability tickets:read-own)
        Route::get('demandeurs/{source}/{externalId}/tickets', [DemandeurController::class, 'index']);
        Route::get('demandeurs/{source}/{externalId}/tickets/{ref}', [DemandeurController::class, 'show']);

        // Référentiels
        Route::get('applications', [ApplicationController::class, 'index']);
        Route::post('applications', [ApplicationController::class, 'store']);
        Route::patch('applications/{application}', [ApplicationController::class, 'update']);
        Route::delete('applications/{application}', [ApplicationController::class, 'destroy']);

        Route::get('categories', [CategorieController::class, 'index']);
        Route::post('categories', [CategorieController::class, 'store']);
        Route::patch('categories/{categorie}', [CategorieController::class, 'update']);
        Route::delete('categories/{categorie}', [CategorieController::class, 'destroy']);
    });
});
