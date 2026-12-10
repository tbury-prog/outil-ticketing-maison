<?php

namespace Database\Factories;

use App\Enums\TypeActeur;
use App\Enums\Visibilite;
use App\Models\Commentaire;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Commentaire> */
class CommentaireFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'auteur_type' => TypeActeur::Utilisateur,
            'auteur_id' => 1,
            'auteur_nom' => 'Tom Bury',
            'texte' => fake()->sentence(),
            'visibilite' => Visibilite::Interne,
        ];
    }

    public function publique(): static
    {
        return $this->state(['visibilite' => Visibilite::Publique]);
    }
}
