<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Categorie;
use App\Models\Historique;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\TypeTicket;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Suppression physique d'une application, d'une catégorie ou d'un type qui n'a jamais servi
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

    /** Supprime le type, si aucun ticket ne l'a et si l'historique ne le cite pas. */
    public function type(TypeTicket $type): void
    {
        DB::transaction(function () use ($type) {
            $tickets = Ticket::withTrashed()->where('type', $type->code)->count();
            if ($tickets > 0) {
                throw ValidationException::withMessages([
                    'type' => "Le type est utilisé par {$this->nombreTickets($tickets)} : désactivez-le plutôt.",
                ]);
            }

            // L'historique garde le code : un ancien type d'un ticket reste lisible.
            $cite = Historique::where('champ', 'type')
                ->where(fn ($q) => $q->where('ancienne_valeur', $type->code)->orWhere('nouvelle_valeur', $type->code))
                ->exists();
            if ($cite) {
                throw ValidationException::withMessages([
                    'type' => "Le type figure dans l'historique de tickets : désactivez-le plutôt.",
                ]);
            }

            $type->delete();
        });
    }

    private function nombreTickets(int $nombre): string
    {
        return $nombre.' ticket'.($nombre > 1 ? 's' : '');
    }
}
