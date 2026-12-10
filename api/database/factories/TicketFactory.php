<?php

namespace Database\Factories;

use App\Enums\PrioriteTicket;
use App\Enums\StatutTicket;
use App\Enums\TypeActeur;
use App\Models\Application;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Tickets de test. La référence est attribuée à partir du compteur de
 * l'application, comme le ferait GenerateurReference.
 *
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'titre' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            // Types de départ, créés par la migration des types.
            'type' => fake()->randomElement(['bug', 'amelioration', 'nouveaute']),
            'priorite' => PrioriteTicket::Normale,
            'statut' => StatutTicket::AFaire,
            'position' => 0,
            'createur_type' => TypeActeur::Utilisateur,
            'createur_id' => 1,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Ticket $ticket) {
            if ($ticket->reference === null) {
                $application = Application::findOrFail($ticket->application_id);
                $application->increment('dernier_numero');
                $ticket->reference = $application->prefixe.'-'.$application->dernier_numero;
            }
            if ($ticket->statut->estFerme() && $ticket->termine_le === null) {
                $ticket->termine_le = now();
            }
        });
    }

    public function statut(StatutTicket $statut): static
    {
        return $this->state(['statut' => $statut]);
    }

    /** Ticket créé par un service pour un demandeur. */
    public function deSource(string $source, string $demandeurId, string $demandeurNom = 'Marie Dupont'): static
    {
        return $this->state([
            'createur_type' => TypeActeur::Service,
            'source' => $source,
            'demandeur_externe_id' => $demandeurId,
            'demandeur_nom' => $demandeurNom,
        ]);
    }
}
