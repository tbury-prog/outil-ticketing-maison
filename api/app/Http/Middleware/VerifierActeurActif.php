<?php

namespace App\Http\Middleware;

use App\Models\Service;
use App\Models\Utilisateur;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuse un utilisateur désactivé (même avec une session ouverte) et un
 * service désactivé (même avec une clé valide).
 */
class VerifierActeurActif
{
    public function handle(Request $request, Closure $next): Response
    {
        $acteur = $request->user();

        if ($acteur instanceof Utilisateur && ! $acteur->actif) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
            }

            throw new AuthenticationException('Compte désactivé.');
        }

        if ($acteur instanceof Service && ! $acteur->actif) {
            throw new AuthenticationException('Service désactivé.');
        }

        return $next($request);
    }
}
