<?php

use App\Http\Middleware\VerifierActeurActif;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Interface équipe : Sanctum en mode SPA (cookie de session + CSRF).
        $middleware->statefulApi();
        $middleware->alias(['acteur.actif' => VerifierActeurActif::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $estApi = fn (Request $request) => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($estApi);

        // Format d'erreur de validation du § 8.1.
        $exceptions->render(function (ValidationException $e, Request $request) use ($estApi) {
            if ($estApi($request)) {
                return response()->json(['message' => 'Données invalides', 'errors' => $e->errors()], $e->status);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($estApi) {
            if ($estApi($request) && $e->getPrevious() instanceof ModelNotFoundException) {
                return response()->json(['message' => 'Ressource introuvable.'], 404);
            }
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) use ($estApi) {
            if ($estApi($request) && $e->getPrevious() instanceof AuthorizationException
                && $e->getMessage() === 'This action is unauthorized.') {
                return response()->json(['message' => 'Action non autorisée.'], 403);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($estApi) {
            if ($estApi($request)) {
                $message = $e->getMessage() === 'Unauthenticated.' ? 'Non authentifié.' : $e->getMessage();

                return response()->json(['message' => $message], 401);
            }
        });
    })->create();
