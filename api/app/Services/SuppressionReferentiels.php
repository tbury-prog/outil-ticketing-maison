<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Categorie;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Suppression physique d'une application ou d'une catégorie qui n'a jamais servi
 * (§ 18.6). Dès qu'un ticket y est rattaché, même supprimé, elle se désactive
 * seulement : l'historique et les anciens tickets restent intacts.
 */
class SuppressionReferentiels
{
    /** Supprime l'application et ses catégories, si aucun ticket ni service n'y est rattaché. */
    public function application(Application $application): void
    {
        DB::transaction(function () use ($application) {
            $tickets = Ticket::withTrashed()->where('application_id', $application->id)->count();
            if ($tickets > 0) {
                throw ValidationException::withMessages([
                    'application' => "L'application est utilisée par {$this->nombreTickets($tickets)} : désactivez-la plutôt.",
                ]);
            }

            $services = Service::where('application_defaut_id', $application->id)->orderBy('nom')->pluck('nom');
            if ($services->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'application' => "L'application est l'application par défaut de {$services->join(', ')} : changez-la d'abord.",
                ]);
            }

            // Sous-catégories d'abord (clé étrangère parent_id).
            Categorie::where('application_id', $application->id)->whereNotNull('parent_id')->delete();
            Categorie::where('application_id', $application->id)->delete();
            $application->delete();
        });
    }

    /** Supprime la catégorie et ses sous-catégories, si aucun ticket n'y est rattaché. */
    public function categorie(Categorie $categorie): void
    {
        DB::transaction(function () use ($categorie) {
            $ids = $categorie->enfants()->pluck('id')->push($categorie->id);
            $tickets = Ticket::withTrashed()->whereIn('categorie_id', $ids)->count();
            if ($tickets > 0) {
                $ou = $ids->count() > 1 ? ' (ou ses sous-catégories)' : '';
                throw ValidationException::withMessages([
                    'categorie' => "La catégorie{$ou} est utilisée par {$this->nombreTickets($tickets)} : désactivez-la plutôt.",
                ]);
            }

            $categorie->enfants()->delete();
            $categorie->delete();
        });
    }

    private function nombreTickets(int $nombre): string
    {
        return $nombre.' ticket'.($nombre > 1 ? 's' : '');
    }
}
